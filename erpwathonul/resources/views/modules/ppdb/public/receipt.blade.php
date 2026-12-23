<x-layouts.public title="Bukti Pendaftaran PPDB" metaDescription="Simpan nomor registrasi dan kode pelacakan (PIN) pendaftaran PPDB Online Anda.">
    <div class="mx-auto max-w-2xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="rounded-2xl border border-[#BBF7D0] bg-white p-5 sm:p-8 shadow-sm">
            <span class="rounded-full bg-[#DCFCE7] px-3 py-1 text-xs font-bold text-[#10634f]">FORMULIR TERKIRIM</span>
            <h1 class="mt-3 text-2xl font-bold text-[#104c40]">Bukti Registrasi PPDB Online</h1>
            <p class="mt-1 text-xs text-[#64748B]">Simpan atau catat Nomor Registrasi dan Kode Pelacakan (PIN) berikut untuk memantau hasil seleksi maupun perbaikan berkas.</p>

            <div class="mt-6 rounded-xl border border-[#E2E8F0] bg-[#F8FAFC] p-5 space-y-3 text-sm">
                <div class="flex flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4 border-b border-[#E2E8F0] pb-2">
                    <span class="text-[#64748B]">Nomor Registrasi</span>
                    <span class="font-mono text-base font-bold text-[#104c40]">{{ $receipt['registration_number'] }}</span>
                </div>
                <div class="flex flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4 border-b border-[#E2E8F0] pb-2">
                    <span class="text-[#64748B]">Kode Pelacakan (PIN)</span>
                    <span class="font-mono text-base font-bold text-[#10634f]">{{ $receipt['tracking_pin'] }}</span>
                </div>
                <div class="flex flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4 border-b border-[#E2E8F0] pb-2">
                    <span class="text-[#64748B]">Nama Calon Santri</span>
                    <span class="font-semibold text-[#111827]">{{ $receipt['full_name'] }}</span>
                </div>
                <div class="flex flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4 border-b border-[#E2E8F0] pb-2">
                    <span class="text-[#64748B]">Unit Pendidikan</span>
                    <span class="font-semibold text-[#111827]">{{ $receipt['unit_name'] }}</span>
                </div>
                <div class="flex flex-col gap-1 sm:flex-row sm:justify-between sm:gap-4">
                    <span class="text-[#64748B]">Gelombang</span>
                    <span class="text-[#111827]">{{ $receipt['wave_name'] }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap gap-3 print:hidden">
                <a href="{{ url('/ppdb/cek-status') }}" class="rounded-lg bg-[#104c40] px-5 py-2 text-xs font-semibold text-white">Cek Status Pendaftaran</a>
                <button type="button" data-print-receipt hidden class="rounded-lg border border-[#E2E8F0] px-5 py-2 text-xs font-semibold text-[#104c40]">Cetak bukti</button>
            </div>
            @include('modules.ppdb.public.end-session')
        </div>
    </div>
</x-layouts.public>
