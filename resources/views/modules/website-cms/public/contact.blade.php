<x-layouts.public :title="$contactPage?->meta_title ?: 'Kontak & Lokasi'" :metaDescription="$contactPage?->meta_description">
    @php
        $settingService = app(\App\Modules\SystemSettingsAudit\Services\SettingService::class);
    @endphp
    <section class="bg-[#104c40] text-white border-b-2 border-b-[#966826]">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Sekretariat &amp; Kunjungan</p>
            <h1 class="mt-2 font-serif text-3xl sm:text-4xl font-bold text-white">{{ $contactPage?->title ?: 'Kontak & Lokasi Pesantren' }}</h1>
            <p class="mt-2 max-w-2xl text-base text-slate-200 leading-relaxed">{{ $contactPage?->subtitle ?: 'Informasi alamat dan sekretariat layanan wali santri.' }}</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8 space-y-4">
                <h2 class="font-serif text-xl font-bold text-[#104c40]">Alamat &amp; Saluran Resmi</h2>
                <p class="text-base text-[#111827] leading-relaxed">{{ $settingService->get('pondok.address', '-') }}</p>
                <div class="space-y-1.5 text-sm text-[#475569]">
                    <p>Telepon / WhatsApp: <strong class="text-[#111827]">{{ $settingService->get('pondok.phone', '-') }}</strong></p>
                    <p>Email Resmi: <strong class="text-[#111827]">{{ $settingService->get('pondok.email', '-') }}</strong></p>
                </div>
                @if ($contactPage)
                    <div class="pt-4 text-sm text-[#334155] border-t border-slate-100 leading-relaxed">{!! $contactPage->content !!}</div>
                @endif
            </div>

            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8 space-y-4">
                <h2 class="font-serif text-xl font-bold text-[#104c40]">Layanan Jam Kerja &amp; PPDB</h2>
                @if (is_array($contactPage?->structured_items))
                    <div class="space-y-3">
                        @foreach ($contactPage->structured_items as $info)
                            <div class="rounded-lg border border-[#E2E8F0] bg-[#f8f8f3] p-4">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#966826]">{{ $info['label'] ?? '-' }}</p>
                                <p class="mt-1 text-sm font-medium text-[#104c40]">{{ $info['value'] ?? '-' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="pt-2">
                    <a href="{{ url('/ppdb') }}" class="inline-flex rounded-md bg-[#10634f] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#14532D] transition">
                        Menuju Portal PPDB Online &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-layouts.public>
