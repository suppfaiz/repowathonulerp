<x-layouts.app title="Backup & Pemulihan" :breadcrumbs="[['label' => 'Sistem'], ['label' => 'Backup & Pemulihan']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Backup &amp; Pemulihan Data</h1>
            <p class="text-sm text-[#64748B]">Kelola cadangan database, berkas privat dan pemeriksaan keamanan hosting.</p>
        </div>

        @can('run', \App\Modules\SystemSettingsAudit\Models\BackupLog::class)
            <div x-data="{ confirmBackup: false }">
                <x-ui.button type="button" variant="primary" x-on:click="confirmBackup = true">
                    <x-icon name="hard-drive" class="h-4 w-4" />
                    Jalankan Backup Sekarang
                </x-ui.button>

                <div
                    x-show="confirmBackup"
                    x-cloak
                    class="fixed inset-0 z-50 flex items-center justify-center bg-[#111827]/50 p-4"
                    role="dialog"
                    aria-modal="true"
                >
                    <div class="w-full max-w-md rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] p-5 shadow-lg">
                        <h3 class="text-base font-semibold text-[#111827]">Konfirmasi Backup Manual</h3>
                        <p class="mt-1.5 text-sm text-[#64748B]">
                            Database dan berkas privat akan disimpan dalam arsip ZIP dengan enkripsi AES-256. Simpan kata sandi ZIP dan salinan .env secara terpisah.
                        </p>
                        <div class="mt-4 flex justify-end gap-2">
                            <x-ui.button type="button" variant="secondary" x-on:click="confirmBackup = false">
                                Batal
                            </x-ui.button>
                            <form method="POST" action="{{ route('system.backups.run') }}">
                                @csrf
                                <x-ui.button type="submit" variant="primary">
                                    Ya, Jalankan Backup
                                </x-ui.button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endcan
    </div>

    @include('modules.system-settings-audit.backups.protection')

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <x-ui.card title="Jadwal Otomatis" subtitle="Konfigurasi Scheduler">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-lg font-bold text-[#111827]">{{ $scheduleTime }} WIB</div>
                    <div class="text-xs text-[#64748B]">Eksekusi harian melalui cPanel Cron</div>
                </div>
                <x-ui.badge :variant="$backupEnabled ? 'success' : 'warning'">
                    {{ $backupEnabled ? 'Aktif' : 'Nonaktif' }}
                </x-ui.badge>
            </div>
        </x-ui.card>

        <x-ui.card title="Retensi Arsip" subtitle="Pembersihan Otomatis">
            <div class="text-lg font-bold text-[#111827]">{{ $retentionDays }} Hari</div>
            <div class="text-xs text-[#64748B]">Arsip kedaluwarsa dihapus saat backup berikutnya berhasil.</div>
        </x-ui.card>

        <x-ui.card title="Backup Berhasil Terakhir" subtitle="Status Cadangan">
            @if ($latestCompleted)
                <div class="text-lg font-bold text-[#111827]">{{ $latestCompleted->created_at?->format('d M Y H:i') }}</div>
                <div class="text-xs text-[#64748B]">
                    Ukuran: {{ number_format(($latestCompleted->file_size_bytes ?? 0) / 1024, 1) }} KB
                </div>
            @else
                <div class="text-sm font-medium text-[#64748B]">Belum ada backup berhasil</div>
            @endif
        </x-ui.card>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <x-ui.card title="Backup otomatis di cPanel" subtitle="Opsional jika hanya memakai backup manual">
            @if ($cronCommand)
                <p class="text-xs text-[#64748B]">
                    Buka <strong>Cron Jobs</strong>, pilih <em>Once Per Minute</em>, lalu salin teks di bawah ke kolom <strong>Command</strong>. Sesuaikan lokasi PHP dengan penyedia hosting.
                </p>
                <div class="mt-2 overflow-x-auto rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3 font-mono text-xs text-[#111827]">
                    {{ $cronCommand }}
                </div>
            @else
                <p class="text-xs text-[#64748B]">Lokasi aplikasi memerlukan pengaturan khusus. Minta penyedia hosting mengatur jadwal Laravel di Cron Jobs. Backup manual tetap dapat digunakan.</p>
            @endif
        </x-ui.card>

        <x-ui.card title="Panduan Pemulihan (Restore)" subtitle="Prosedur darurat cPanel">
            <ol class="list-decimal space-y-1 pl-4 text-xs text-[#64748B]">
                <li>Unduh arsip <code>.zip</code> oleh Super Administrator atau salin berkas dari <code>storage/app/private/backups/</code>.</li>
                <li>Ekstrak di perangkat tepercaya dengan aplikasi yang mendukung ZIP AES-256 dan kata sandi saat backup dibuat.</li>
                <li>Impor <code>database.sql</code> melalui <strong>phpMyAdmin</strong> pada cPanel ke database target.</li>
                <li>Salin kembali isi direktori <code>private-files/</code> ke <code>storage/app/private/</code> tanpa mengubah nama atau jalur berkas. Gunakan kembali <code>APP_KEY</code> asli beserta kunci sebelumnya.</li>
            </ol>
        </x-ui.card>
    </div>

    <x-ui.card title="Riwayat Eksekusi Backup" subtitle="Catatan backup otomatis dan manual">
        @if ($backups->isEmpty())
            <x-ui.empty-state
                icon="hard-drive"
                title="Belum ada riwayat backup"
                description="Jalankan backup manual atau aktifkan cron job cPanel untuk membuat arsip pertama."
            />
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-left text-sm">
                    <thead class="bg-[#F8FAFC] text-xs font-semibold uppercase tracking-wider text-[#64748B]">
                        <tr>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Pemicu</th>
                            <th class="px-4 py-3">Cakupan</th>
                            <th class="px-4 py-3">Ukuran</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Catatan</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0] bg-[#FFFFFF]">
                        @foreach ($backups as $backup)
                            <tr class="hover:bg-[#F8FAFC]">
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-[#111827]">
                                    <div class="font-medium">{{ $backup->created_at?->format('d M Y H:i:s') }}</div>
                                    @if ($backup->expires_at)
                                        <div class="text-[11px] text-[#64748B]">Kedaluwarsa: {{ $backup->expires_at->format('d M Y') }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs">
                                    <div class="font-medium text-[#111827]">{{ ucfirst($backup->trigger_type) }}</div>
                                    <div class="text-[11px] text-[#64748B]">{{ $backup->triggeredBy?->name ?? 'Scheduler / CLI' }}</div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-[#64748B]">
                                    {{ $backup->scope }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs text-[#111827]">
                                    {{ $backup->file_size_bytes ? number_format($backup->file_size_bytes / 1024, 1).' KB' : '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs">
                                    @if ($backup->status === 'completed')
                                        <x-ui.badge variant="success">Completed</x-ui.badge>
                                    @elseif ($backup->status === 'failed')
                                        <x-ui.badge variant="danger">Failed</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning">{{ ucfirst($backup->status) }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-[#64748B]">
                                    {{ $backup->message ?? '-' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-xs">
                                    @if ($backup->status === 'completed' && $backup->file_path)
                                        @can('download', $backup)
                                            <a
                                                href="{{ route('system.backups.download', $backup) }}"
                                                class="inline-flex items-center gap-1 rounded-lg border border-[#E2E8F0] bg-[#FFFFFF] px-2.5 py-1.5 text-xs font-medium text-pondok-900 hover:bg-[#F8FAFC]"
                                            >
                                                <x-icon name="download" class="h-3.5 w-3.5" />
                                                Unduh ZIP
                                            </a>
                                        @else
                                            <span class="text-[#64748B]">Hanya Super Admin</span>
                                        @endcan
                                    @else
                                        <span class="text-[#64748B]">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $backups->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>
