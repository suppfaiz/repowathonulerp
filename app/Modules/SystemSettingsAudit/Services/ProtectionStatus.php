<?php

namespace App\Modules\SystemSettingsAudit\Services;

use App\Modules\SystemSettingsAudit\Models\AuditLog;
use App\Modules\SystemSettingsAudit\Models\BackupLog;
use Illuminate\Support\Facades\Storage;

final class ProtectionStatus
{
    public static function alerts(): array
    {
        $rules = [
            'upload.unscanned' => [1, 'unggahan belum dipindai antivirus'],
            'upload.blocked' => [1, 'unggahan ditolak antivirus'],
            'auth.rate_limited' => [1, 'pembatasan percobaan masuk'],
            'auth.login_failed' => [5, 'percobaan masuk gagal'],
            'auth.email_code_failed' => [5, 'verifikasi email gagal'],
            'backup.failed' => [1, 'backup gagal'],
            'backup.key_downloaded' => [1, 'unduhan kata sandi backup'],
            'backup.downloaded' => [3, 'unduhan backup'],
        ];

        $counts = AuditLog::query()->where('created_at', '>=', now()->subDay())
            ->whereIn('event', array_keys($rules))->groupBy('event')
            ->selectRaw('event, count(*) as total')->pluck('total', 'event');
        $alerts = [];
        foreach ($rules as $event => [$threshold, $label]) {
            if (($counts[$event] ?? 0) >= $threshold) {
                $alerts[] = $counts[$event].' '.$label;
            }
        }

        return $alerts;
    }

    public function checks(ClamScanner $scanner): array
    {
        // Optional diagnostics must not prevent access to backup history or recovery.
        return [
            'Antivirus ClamAV dapat dihubungi' => rescue(fn () => $scanner->available(), false),
            'PHP mendukung ZIP AES-256' => rescue(fn () => EncryptedArchive::supported(), false),
            'Mode produksi tanpa debug' => app()->isProduction() && ! config('app.debug'),
            'HTTPS dan cookie sesi Secure, HttpOnly serta SameSite' => request()->isSecure()
                && config('session.secure') && config('session.http_only') && in_array(config('session.same_site'), ['lax', 'strict'], true),
            ...rescue(fn () => $this->filesystemChecks(), ['Lokasi dan izin berkas belum dapat diperiksa' => false]),
            'Tidak ada backup lama tanpa penanda AES-256' => ! BackupLog::query()->where('status', 'completed')
                ->where('file_path', 'not like', '%-aes256.zip')->exists(),
        ];
    }

    private function filesystemChecks(): array
    {
        $root = request()->server('DOCUMENT_ROOT');
        $root = $root ? realpath($root) : false;
        $env = base_path('.env');
        $private = Storage::disk('local')->path('');
        $separate = $root !== false;
        foreach ([$env, base_path('vendor'), storage_path(), $private] as $path) {
            $resolved = realpath($path);
            if (! $resolved || ! $root || str_starts_with($resolved.'/', rtrim($root, '/').'/')) {
                $separate = false;
            }
        }

        $privateMode = function_exists('fileperms') && is_dir($private) ? fileperms($private) : false;
        $envMode = function_exists('fileperms') && is_file($env) ? fileperms($env) : false;

        return [
            'Konfigurasi .env hanya dapat dibaca pemilik' => $envMode !== false && is_readable($env) && ($envMode & 0077) === 0,
            'Konfigurasi, dependensi dan data di luar folder web' => $separate,
            'Folder web tanpa tautan storage' => $root && ! is_link($root.'/storage') && ! is_dir($root.'/storage'),
            'Penyimpanan privat dapat ditulis dan tidak terbuka untuk semua pengguna' => $privateMode !== false && is_writable($private) && ($privateMode & 0007) === 0,
        ];
    }
}
