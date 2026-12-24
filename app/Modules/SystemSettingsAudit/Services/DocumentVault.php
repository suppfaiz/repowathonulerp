<?php

namespace App\Modules\SystemSettingsAudit\Services;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class DocumentVault
{
    private const MARKER = "WQ-FILE-1\n";

    private const DIRECTORIES = ['students/photos/', 'staff/photos/', 'documents/', 'ppdb/documents/', 'finance/transfers/'];

    public function protects(string $path): bool
    {
        return Str::startsWith($path, self::DIRECTORIES) && ! str_contains($path, '..') && ! str_contains($path, '\\');
    }

    public function seal(string $path, string $bytes): string
    {
        // Keep the file's storage identity inside the authenticated Laravel payload.
        return self::MARKER.Crypt::encryptString($path."\0".$bytes);
    }

    public function open(string $path, string $bytes): string
    {
        if (! str_starts_with($bytes, self::MARKER)) {
            // Old files are still usable until the administrator upgrades them.
            if (str_contains(basename($path), '-sealed.') || str_starts_with($bytes, 'WQ-FILE-')) {
                throw new DecryptException('Berkas privat rusak.');
            }

            return $bytes;
        }

        $payload = Crypt::decryptString(substr($bytes, strlen(self::MARKER)));
        if (! str_starts_with($payload, $path."\0")) {
            throw new DecryptException('Identitas berkas privat tidak sesuai.');
        }

        return substr($payload, strlen($path) + 1);
    }

    public function copy(string $source, string $target): void
    {
        $disk = Storage::disk('local');
        if (! $this->protects($source) || ! $this->protects($target) ||
            realpath($disk->path($source)) !== realpath($disk->path('')).DIRECTORY_SEPARATOR.$source) {
            throw new RuntimeException('Lokasi berkas privat tidak valid.');
        }
        $contents = $disk->get($source);
        if (! is_string($contents)
            || ! $disk->put($target, $this->seal($target, $this->open($source, $contents)), 'private')) {
            throw new RuntimeException('Gagal menyalin berkas privat.');
        }
    }

    /** Re-encrypt a bounded batch without replacing an original until its copy verifies. */
    public function upgrade(int $limit = 10): int
    {
        $disk = Storage::disk('local');
        $count = 0;
        foreach (self::DIRECTORIES as $directory) {
            foreach ($disk->allFiles($directory) as $path) {
                $full = $disk->path($path);
                if (realpath($full) !== realpath($disk->path('')).DIRECTORY_SEPARATOR.$path || is_link($full) || str_starts_with(basename($path), '.') ||
                    ! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'webp', 'png'], true)) {
                    continue;
                }
                if (file_get_contents($full, false, null, 0, strlen(self::MARKER)) === self::MARKER) {
                    continue;
                }
                if (filesize($full) > 5242880 || ! ($bytes = $disk->get($path))) {
                    throw new RuntimeException('Ukuran berkas lama tidak sesuai.');
                }
                $this->open($path, $bytes);
                $temp = tempnam(dirname($full), '.sealing-');
                if (! $temp) {
                    throw new RuntimeException('Tidak dapat menyiapkan berkas sementara.');
                }
                try {
                    if (realpath(dirname($temp)) !== realpath(dirname($full))) {
                        throw new RuntimeException('Lokasi sementara tidak sesuai.');
                    }
                    $encrypted = $this->seal($path, $bytes);
                    if (file_put_contents($temp, $encrypted) !== strlen($encrypted)
                        || $this->open($path, file_get_contents($temp)) !== $bytes
                        || ! is_file($full) || ! rename($temp, $full)) {
                        throw new RuntimeException('Gagal memverifikasi salinan terenkripsi.');
                    }
                } finally {
                    if (is_file($temp)) {
                        unlink($temp);
                    }
                }
                if (++$count >= $limit) {
                    return $count;
                }
            }
        }

        return $count;
    }
}
