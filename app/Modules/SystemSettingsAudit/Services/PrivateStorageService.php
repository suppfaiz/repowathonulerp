<?php

namespace App\Modules\SystemSettingsAudit\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Validates uploads by actual MIME/content signature and persists them on the private disk.
 */
class PrivateStorageService
{
    public function __construct(
        private readonly DocumentVault $vault,
        private readonly UploadProtection $protection,
    ) {
    }

    private function readable(string $path): bool
    {
        if (! preg_match('~^[a-zA-Z0-9_/-]+[.][a-zA-Z0-9]+$~D', $path) || str_starts_with($path, '/')) {
            return false;
        }
        $disk = Storage::disk('local');
        $file = $disk->path($path);

        return is_file($file) && realpath($file) === realpath($disk->path('')).DIRECTORY_SEPARATOR.$path;
    }

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_BRANDING_MIMES = [
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/webp' => ['webp'],
        'image/x-icon' => ['ico'],
        'image/vnd.microsoft.icon' => ['ico'],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_PHOTO_MIMES = [
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/webp' => ['webp'],
    ];

    /**
     * @var array<string, list<string>>
     */
    private const ALLOWED_DOCUMENT_MIMES = [
        'application/pdf' => ['pdf'],
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/webp' => ['webp'],
    ];

    public function storeBrandingImage(UploadedFile $file, string $prefix = 'asset', int $maxKilobytes = 2048): string
    {
        return $this->validateAndStore($file, 'branding', $prefix, self::ALLOWED_BRANDING_MIMES, $maxKilobytes)['path'];
    }

    public function storePrivatePhoto(UploadedFile $file, string $directory, string $prefix = 'photo', int $maxKilobytes = 2048): string
    {
        return $this->validateAndStore($file, trim($directory, '/'), $prefix, self::ALLOWED_PHOTO_MIMES, $maxKilobytes)['path'];
    }

    /**
     * @return array{path: string, mime_type: string, size: int, original_filename: string}
     */
    public function storePrivateDocument(UploadedFile $file, string $directory = 'documents', string $prefix = 'doc', int $maxKilobytes = 5120): array
    {
        return $this->validateAndStore($file, trim($directory, '/'), $prefix, self::ALLOWED_DOCUMENT_MIMES, $maxKilobytes);
    }

    public function readPrivateContents(string $relativePath): ?string
    {
        if (! $this->readable($relativePath)) {
            return null;
        }

        $contents = Storage::disk('local')->get($relativePath);

        return is_string($contents) && $this->vault->protects($relativePath)
            ? $this->vault->open($relativePath, $contents) : $contents;
    }

    public function readPrivateAsDataUri(?string $relativePath): ?string
    {
        if ($relativePath === null || ! Str::startsWith($relativePath, ['branding/', 'students/photos/', 'staff/photos/'])) {
            return null;
        }

        $contents = $this->readPrivateContents($relativePath);
        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->buffer($contents) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }

    public function deleteIfExists(?string $relativePath): void
    {
        if ($relativePath !== null && $relativePath !== '' && Storage::disk('local')->exists($relativePath)) {
            Storage::disk('local')->delete($relativePath);
        }
    }

    public function streamPrivateFile(string $relativePath, ?string $downloadName = null, array $headers = []): StreamedResponse
    {
        if (! $this->readable($relativePath)) {
            abort(404);
        }

        $safeHeaders = array_merge([
            'X-Content-Type-Options' => 'nosniff',
        ], $headers);

        if ($this->vault->protects($relativePath)) {
            try {
                $contents = $this->readPrivateContents($relativePath);
            } catch (\Illuminate\Contracts\Encryption\DecryptException) {
                abort(503, 'Tidak dapat membuka berkas privat. Hubungi administrator.');
            }
            abort_if($contents === null, 404);
            $safeHeaders['Cache-Control'] = 'private, no-store';
            $safeHeaders['Content-Type'] = (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) ?: 'application/octet-stream';
            $safeHeaders['Content-Security-Policy'] = "default-src 'none'; sandbox";
            $send = static function () use ($contents): void {
                echo $contents;
            };

            return $downloadName === null
                ? response()->stream($send, 200, $safeHeaders)
                : response()->streamDownload($send, $downloadName, $safeHeaders);
        }

        if ($downloadName !== null) {
            $safeHeaders['Cache-Control'] = 'private, no-store';
            $safeHeaders = array_merge([
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ], $safeHeaders);

            return Storage::disk('local')->download($relativePath, $downloadName, $safeHeaders);
        }

        return Storage::disk('local')->response($relativePath, null, $safeHeaders);
    }

    /**
     * @param  array<string, list<string>>  $allowedMimes
     * @return array{path: string, mime_type: string, size: int, original_filename: string}
     */
    private function validateAndStore(
        UploadedFile $file,
        string $directory,
        string $prefix,
        array $allowedMimes,
        int $maxKilobytes
    ): array {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('Berkas yang diunggah tidak valid.');
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxKilobytes * 1024) {
            throw new InvalidArgumentException("Ukuran berkas melebihi batas {$maxKilobytes} KB atau kosong.");
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new InvalidArgumentException('Berkas sementara tidak dapat dibaca.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($realPath);

        if (! is_string($detectedMime) || ! array_key_exists($detectedMime, $allowedMimes)) {
            throw new InvalidArgumentException('Format berkas tidak diizinkan berdasarkan pemeriksaan isi berkas.');
        }

        $contents = file_get_contents($realPath);
        if ($contents === false) {
            throw new InvalidArgumentException('Gagal membaca isi berkas yang diunggah.');
        }

        if (in_array($detectedMime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            $imageInfo = @getimagesize($realPath);
            if ($imageInfo === false || $imageInfo[0] * $imageInfo[1] > 25000000) {
                throw new InvalidArgumentException('Gambar tidak valid atau melebihi 25 megapiksel.');
            }
        } elseif ($detectedMime === 'application/pdf' && ! str_starts_with(ltrim($contents), '%PDF-')) {
            throw new InvalidArgumentException('Header berkas PDF tidak valid.');
        }

        $private = $this->vault->protects($directory.'/');
        if (! preg_match('~^[a-zA-Z0-9_-]+$~D', $prefix)
            || (! $private && ! in_array($directory, ['cms/media', 'branding'], true))) {
            throw new InvalidArgumentException('Direktori unggahan tidak valid.');
        }
        $this->protection->inspect($contents, $directory);
        $extension = $allowedMimes[$detectedMime][0];
        $filename = sprintf('%s-%s.%s', $prefix, strtolower((string) Str::ulid()).($private ? '-sealed' : ''), $extension);
        $relativePath = $directory.'/'.$filename;

        $stored = $private ? $this->vault->seal($relativePath, $contents) : $contents;
        if (! Storage::disk('local')->put($relativePath, $stored, 'private')) {
            throw new InvalidArgumentException('Berkas gagal disimpan. Periksa ruang penyimpanan dan izin direktori.');
        }

        $originalName = basename((string) $file->getClientOriginalName());
        $originalName = preg_replace('/[^A-Za-z0-9._-]/', '_', $originalName) ?: ($filename);

        return [
            'path' => $relativePath,
            'mime_type' => $detectedMime,
            'size' => strlen($contents),
            'original_filename' => Str::limit($originalName, 240, ''),
        ];
    }
}
