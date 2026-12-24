<section id="perlindungan" class="space-y-4">
    <x-ui.card title="Perlindungan data" subtitle="Pemeriksaan konfigurasi aplikasi dan hosting saat ini">
        @if ($alerts)
            <div class="mb-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900" role="status">
                <strong>Perlu ditinjau dalam 24 jam terakhir</strong>
                <ul class="list-disc pl-5">
                    @foreach ($alerts as $alert)
                        <li>{{ $alert }}</li>
                    @endforeach
                </ul>
                @can('audit-logs.view')
                    <a href="{{ route('system.audit-logs.index') }}" class="underline">Buka log audit</a>
                @endcan
            </div>
        @endif
        <div class="grid gap-3 text-sm md:grid-cols-2">
            @foreach ($checks as $label => $passed)
                <div class="flex items-center justify-between gap-3">
                    <span>{{ $label }}</span>
                    <x-ui.badge :variant="$passed ? 'success' : 'warning'">{{ $passed ? 'OK' : 'Periksa' }}</x-ui.badge>
                </div>
            @endforeach
        </div>
        <div class="mt-4 space-y-2 text-xs leading-relaxed text-[#475569]">
            <p>Jika antivirus tidak tersedia, unggahan yang lolos validasi tetap diterima. Periksa log dan pindai berkas sebelum membukanya. Untuk mengaktifkan pemindaian, minta lokasi socket Unix ClamAV dari hosting lalu isi <code>ERP_CLAMD_SOCKET</code> di <code>.env</code>.</p>
            <p>Arsip lama tetap dalam format asal sampai dihapus sesuai retensi. Chat yang selesai dihapus setelah 30 hari. Salinannya dalam backup mengikuti retensi arsip.</p>
        </div>
    </x-ui.card>
    @if (auth()->user()->isSuperAdmin() && auth()->user()->can('run', \App\Modules\SystemSettingsAudit\Models\BackupLog::class))
        <x-ui.card title="Kunci pemulihan dan berkas lama" subtitle="Khusus Super Administrator">
            <p class="text-sm">Simpan kata sandi ZIP dan salinan asli <code>.env</code> di tempat aman, terpisah dari arsip. Dokumen terenkripsi memerlukan <code>APP_KEY</code> asli. Jangan ganti atau buat ulang kunci ini.</p>
            <form method="POST" action="{{ route('system.backups.key') }}" class="mt-3 flex flex-wrap items-center gap-2">
                @csrf
                <input type="password" name="current_password" autocomplete="current-password" required aria-label="Kata sandi akun administrator" placeholder="Kata sandi akun Anda" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm sm:w-auto">
                <x-ui.button type="submit" variant="secondary">Unduh kata sandi ZIP</x-ui.button>
            </form>
            @error('current_password') <p role="alert" class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-semibold">Enkripsi dokumen lama</summary>
                <p class="mt-2">Buat backup baru dahulu. Setiap proses mengenkripsi maksimal 10 foto, berkas PPDB, dokumen atau bukti transfer lama. Jalankan lagi hingga antrean kosong.</p>
                <form method="POST" action="{{ route('system.backups.protect') }}" class="mt-3 space-y-3">
                    @csrf
                    <label class="flex items-start gap-2">
                        <input type="checkbox" name="confirmed" value="1" required>
                        Saya sudah menyimpan backup 24 jam terakhir, kata sandi ZIP dan salinan .env.
                    </label>
                    <div class="flex flex-wrap items-center gap-2">
                        <input type="password" name="current_password" autocomplete="current-password" required aria-label="Konfirmasi kata sandi administrator" placeholder="Kata sandi akun Anda" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm sm:w-auto">
                        <x-ui.button type="submit">Enkripsi berkas lama</x-ui.button>
                    </div>
                </form>
            </details>
        </x-ui.card>
    @endif
</section>
