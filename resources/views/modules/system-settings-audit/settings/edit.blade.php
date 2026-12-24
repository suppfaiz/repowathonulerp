<x-layouts.app title="Pengaturan Pondok" :breadcrumbs="[['label' => 'Sistem'], ['label' => 'Pengaturan Pondok']]">
    <div>
        <h1 class="text-xl font-bold text-[#111827]">Pengaturan Pondok & Sistem</h1>
        <p class="text-sm text-[#64748B]">Kelola identitas lembaga, logo resmi, kebijakan keamanan sesi & MFA, serta retensi backup.</p>
    </div>

    <x-ui.form-errors />
    @include('modules.system-settings-audit.settings.email-verification')

    <form method="POST" action="{{ route('system.settings.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        <input type="hidden" name="expected_updated_at" value="{{ old('expected_updated_at', $latestUpdatedAt) }}">

        <x-ui.card title="Identitas Pondok Pesantren" subtitle="Informasi utama ini tampil pada portal dan dokumen resmi.">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-ui.form-field label="Nama Resmi Pondok" name="pondok_name" required>
                    <input id="pondok_name" name="pondok_name" type="text" value="{{ old('pondok_name', $settings['pondok.name'] ?? '') }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                </x-ui.form-field>

                <x-ui.form-field label="Nama Singkat" name="pondok_short_name" required>
                    <input id="pondok_short_name" name="pondok_short_name" type="text" value="{{ old('pondok_short_name', $settings['pondok.short_name'] ?? '') }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                </x-ui.form-field>

                <x-ui.form-field label="Nomor Telepon" name="pondok_phone" required>
                    <input id="pondok_phone" name="pondok_phone" type="text" value="{{ old('pondok_phone', $settings['pondok.phone'] ?? '') }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                </x-ui.form-field>

                <x-ui.form-field label="Email Resmi" name="pondok_email" required>
                    <input id="pondok_email" name="pondok_email" type="email" value="{{ old('pondok_email', $settings['pondok.email'] ?? '') }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                </x-ui.form-field>

                <div class="sm:col-span-2">
                    <x-ui.form-field label="Alamat Lengkap" name="pondok_address" required>
                        <textarea id="pondok_address" name="pondok_address" rows="2" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">{{ old('pondok_address', $settings['pondok.address'] ?? '') }}</textarea>
                    </x-ui.form-field>
                </div>

                <x-ui.form-field label="Motto Pondok" name="pondok_motto">
                    <input id="pondok_motto" name="pondok_motto" type="text" value="{{ old('pondok_motto', $settings['pondok.motto'] ?? '') }}" @disabled(!$canUpdate) class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                </x-ui.form-field>

                <x-ui.form-field label="Nama Pengasuh / Pimpinan" name="pondok_pengasuh_name" required>
                    <input id="pondok_pengasuh_name" name="pondok_pengasuh_name" type="text" value="{{ old('pondok_pengasuh_name', $settings['pondok.pengasuh_name'] ?? '') }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                </x-ui.form-field>

                <div class="sm:col-span-2">
                    <x-ui.form-field label="Sambutan Singkat Pengasuh" name="pondok_pengasuh_greeting">
                        <textarea id="pondok_pengasuh_greeting" name="pondok_pengasuh_greeting" rows="2" @disabled(!$canUpdate) class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">{{ old('pondok_pengasuh_greeting', $settings['pondok.pengasuh_greeting'] ?? '') }}</textarea>
                    </x-ui.form-field>
                </div>

                <x-ui.form-field label="Zona Waktu" name="pondok_timezone" required>
                    <select id="pondok_timezone" name="pondok_timezone" @disabled(!$canUpdate) class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                        @foreach (['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'] as $tz)
                            <option value="{{ $tz }}" @selected(old('pondok_timezone', $settings['pondok.timezone'] ?? 'Asia/Jakarta') === $tz)>{{ $tz }}</option>
                        @endforeach
                    </select>
                </x-ui.form-field>

                <x-ui.form-field label="Bahasa Antarmuka" name="pondok_locale" required>
                    <select id="pondok_locale" name="pondok_locale" @disabled(!$canUpdate) class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                        <option value="id" @selected(old('pondok_locale', $settings['pondok.locale'] ?? 'id') === 'id')>Bahasa Indonesia</option>
                        <option value="en" @selected(old('pondok_locale', $settings['pondok.locale'] ?? 'id') === 'en')>English</option>
                    </select>
                </x-ui.form-field>
            </div>
        </x-ui.card>

        <x-ui.card title="Branding & Logo Resmi" subtitle="Berkas disimpan aman di penyimpanan privat tanpa memerlukan symlink publik.">
            <div class="grid gap-6 sm:grid-cols-2">
                <div class="space-y-3">
                    <img src="{{ !empty($settings['branding.logo_path']) ? route('branding.asset', 'logo') : route('branding.emblem') }}"
                        alt="Logo Pondok" class="h-16 w-16 rounded-lg border border-[#E2E8F0] object-contain p-1">
                    @if ($canUpdate && !empty($settings['branding.logo_path']))
                        <label class="flex items-center gap-2 text-sm text-red-700">
                            <input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))>
                            Hapus logo dan gunakan logo bawaan
                        </label>
                    @endif
                    <x-ui.form-field label="Unggah Logo Pondok (PNG/JPG/WebP, maks 2 MB)" name="logo">
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" @disabled(!$canUpdate) class="block w-full text-xs text-[#64748B]">
                    </x-ui.form-field>
                </div>

                <div class="space-y-3">
                    <img src="{{ !empty($settings['branding.favicon_path']) ? route('branding.asset', 'favicon') : route('branding.emblem') }}"
                        alt="Favicon Pondok" class="h-10 w-10 rounded border border-[#E2E8F0] object-contain p-1">
                    @if ($canUpdate && !empty($settings['branding.favicon_path']))
                        <label class="flex items-center gap-2 text-sm text-red-700">
                            <input type="checkbox" name="remove_favicon" value="1" @checked(old('remove_favicon'))>
                            Hapus favicon dan gunakan ikon bawaan
                        </label>
                    @endif
                    <x-ui.form-field label="Unggah Favicon (PNG/ICO, maks 512 KB)" name="favicon">
                        <input id="favicon" name="favicon" type="file" accept="image/png,image/x-icon" @disabled(!$canUpdate) class="block w-full text-xs text-[#64748B]">
                    </x-ui.form-field>
                </div>
            </div>
        </x-ui.card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-ui.card title="Kebijakan Keamanan" subtitle="Mengatur batas waktu sesi menganggur dan kewajiban MFA.">
                <div class="space-y-4">
                    <x-ui.form-field label="Batas Sesi Idle (Menit)" name="security_session_timeout_minutes" required>
                        <input id="security_session_timeout_minutes" name="security_session_timeout_minutes" type="number" min="5" max="1440" value="{{ old('security_session_timeout_minutes', $settings['security.session_timeout_minutes'] ?? 120) }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                    </x-ui.form-field>

                    <x-ui.form-field label="Kebijakan MFA (TOTP)" name="security_admin_mfa_policy" required>
                        <select id="security_admin_mfa_policy" name="security_admin_mfa_policy" @disabled(!$canUpdate) class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                            <option value="optional" @selected(old('security_admin_mfa_policy', $settings['security.admin_mfa_policy'] ?? 'optional') === 'optional')>Opsional untuk semua pengguna</option>
                            <option value="required_for_admins" @selected(old('security_admin_mfa_policy', $settings['security.admin_mfa_policy'] ?? 'optional') === 'required_for_admins')>Wajib untuk Administrator & Pengasuh</option>
                            <option value="required_for_all" @selected(old('security_admin_mfa_policy', $settings['security.admin_mfa_policy'] ?? 'optional') === 'required_for_all')>Wajib untuk seluruh pengguna</option>
                        </select>
                    </x-ui.form-field>
                </div>
            </x-ui.card>

            <x-ui.card title="Preferensi Backup Otomatis" subtitle="Dijalankan melalui cPanel Cron Job ke Laravel Scheduler.">
                <div class="space-y-4">
                    <label class="inline-flex items-center gap-2 text-sm">
                        <input type="hidden" name="backup_enabled" value="0" @disabled(!$canUpdate)>
                        <input type="checkbox" name="backup_enabled" value="1" @checked(old('backup_enabled', $settings['backup.enabled'] ?? true)) @disabled(!$canUpdate) class="rounded border-[#E2E8F0] text-pondok-900 focus:ring-pondok-900">
                        <span>Aktifkan backup terjadwal otomatis</span>
                    </label>

                    <x-ui.form-field label="Masa Simpan Arsip Backup (Hari)" name="backup_retention_days" required>
                        <input id="backup_retention_days" name="backup_retention_days" type="number" min="1" max="365" value="{{ old('backup_retention_days', $settings['backup.retention_days'] ?? 14) }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                    </x-ui.form-field>

                    <x-ui.form-field label="Waktu Eksekusi Harian (HH:MM)" name="backup_schedule_time" required>
                        <input id="backup_schedule_time" name="backup_schedule_time" type="time" value="{{ old('backup_schedule_time', $settings['backup.schedule_time'] ?? '02:00') }}" @disabled(!$canUpdate) required class="w-full rounded-lg border border-[#E2E8F0] px-3.5 py-2 text-sm focus:border-pondok-900 focus:outline-none disabled:bg-[#F8FAFC]">
                    </x-ui.form-field>
                </div>
            </x-ui.card>
        </div>

        @if ($canUpdate)
            <div class="system-actions">
                <x-ui.button type="submit">Simpan Seluruh Pengaturan</x-ui.button>
            </div>
        @endif
    </form>
</x-layouts.app>
