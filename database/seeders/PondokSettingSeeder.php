<?php

namespace Database\Seeders;

use App\Modules\SystemSettingsAudit\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Seeds default Pondok Pesantren identity, security, and backup settings.
 */
class PondokSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['group' => 'pondok', 'key' => 'pondok.name', 'value' => Setting::DEFAULT_NAME, 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.short_name', 'value' => Setting::DEFAULT_SHORT_NAME, 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.address', 'value' => 'Jl. Pesantren No. 1, Indonesia', 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.phone', 'value' => '+62 811-0000-0000', 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.email', 'value' => 'info@pesantren.test', 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.motto', 'value' => 'Berakhlak Mulia, Berilmu Amaliah, Mandiri', 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.pengasuh_name', 'value' => 'KH. Pengasuh Pondok', 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.pengasuh_greeting', 'value' => 'Selamat datang di Sistem Informasi Terpadu Pondok Pesantren.', 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.timezone', 'value' => 'Asia/Jakarta', 'value_type' => 'string'],
            ['group' => 'pondok', 'key' => 'pondok.locale', 'value' => 'id', 'value_type' => 'string'],
            ['group' => 'branding', 'key' => 'branding.logo_path', 'value' => null, 'value_type' => 'file'],
            ['group' => 'branding', 'key' => 'branding.favicon_path', 'value' => null, 'value_type' => 'file'],
            ['group' => 'security', 'key' => 'security.session_timeout_minutes', 'value' => '120', 'value_type' => 'integer'],
            ['group' => 'security', 'key' => 'security.admin_mfa_policy', 'value' => 'optional', 'value_type' => 'string'],
            ['group' => 'backup', 'key' => 'backup.enabled', 'value' => '1', 'value_type' => 'boolean'],
            ['group' => 'backup', 'key' => 'backup.retention_days', 'value' => '14', 'value_type' => 'integer'],
            ['group' => 'backup', 'key' => 'backup.schedule_time', 'value' => '02:00', 'value_type' => 'string'],
        ];

        foreach ($defaults as $item) {
            Setting::query()->firstOrCreate(
                ['key' => $item['key']],
                $item
            );
        }
    }
}
