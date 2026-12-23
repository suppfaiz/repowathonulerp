<?php

namespace App\Modules\SystemSettingsAudit\Console\Commands;

use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Services\TransferService;
use App\Modules\SystemSettingsAudit\Models\BackupLog;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class CheckProductionCommand extends Command
{
    protected $signature = 'erp:check-production';

    protected $description = 'Periksa kesiapan konfigurasi cPanel tanpa mengirim email atau melakukan transaksi';

    public function handle(SettingService $settings, TransferService $transfers): int
    {
        $url = rtrim((string) config('app.url'), '/');
        $smtp = config('mail.mailers.smtp');
        $checks = [
            'Mode produksi, APP_KEY dan debug nonaktif' => app()->isProduction() && filled(config('app.key')) && ! config('app.debug'),
            'APP_URL HTTPS domain pondok tanpa subfolder' => preg_match('~^https://[a-z0-9.-]+(?::[0-9]+)?$~iD', $url)
                && filter_var($url, FILTER_VALIDATE_URL) && ! in_array(parse_url($url, PHP_URL_HOST), ['localhost', 'erp.example.org'], true),
            'Sesi database terenkripsi, Secure, HttpOnly, SameSite' => config('session.driver') === 'database'
                && config('session.encrypt') && config('session.secure') && config('session.http_only')
                && in_array(config('session.same_site'), ['lax', 'strict'], true),
            'Konfigurasi SMTP dengan TLS dan alamat pengirim' => config('mail.default') === 'smtp'
                && $smtp['require_tls'] && filled($smtp['host']) && filled($smtp['username']) && filled($smtp['password'])
                && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL),
            'Build frontend dan direktori privat' => is_file(public_path('build/manifest.json')) && ! file_exists(public_path('hot'))
                && ! is_link(public_path('storage')) && is_writable(storage_path('app/private')) && is_writable(app()->bootstrapPath('cache')),
        ];

        try {
            $checks['MySQL dan waktu Jakarta'] = DB::connection()->getDriverName() === 'mysql'
                && config('app.timezone') === 'Asia/Jakarta' && DB::scalar('SELECT @@session.time_zone') === '+07:00';
            $checks['Seluruh migrasi diterapkan'] = ! array_diff(
                array_keys(app('migrator')->getMigrationFiles(database_path('migrations'))),
                app('migrator')->getRepository()->getRan()
            );
            $checks['Super Administrator aktif dan sandi awal sudah diganti'] = User::query()
                ->where('is_active', true)->where('must_change_password', false)
                ->whereHas('roles', fn ($query) => $query->where('slug', 'super-administrator'))->exists();
            $checks['Rekening di Keuangan → Rekonsiliasi'] = $transfers->destination() !== null;
            $backup = BackupLog::query()->where('status', 'completed')->where('created_at', '>=', now()->subHours(26))
                ->latest('id')->first();
            $checks['Backup aktif dan arsip 26 jam terakhir tersedia'] = $settings->get('backup.enabled', false)
                && $backup?->file_path && Storage::disk('local')->exists($backup->file_path);
        } catch (Throwable) {
            $checks['Koneksi, migrasi dan data awal database'] = false;
        }

        foreach ($checks as $label => $ok) {
            $ok ? $this->info("[OK] {$label}") : $this->error("[PERIKSA] {$label}");
        }
        $this->line('Uji sertifikat HTTPS, penerimaan email, hasil cron dan kecocokan rekening secara terpisah.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
