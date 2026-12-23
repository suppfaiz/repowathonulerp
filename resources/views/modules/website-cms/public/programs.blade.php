<x-layouts.public :title="$programPage?->meta_title ?: 'Program Pendidikan'" :metaDescription="$programPage?->meta_description">
    <section class="bg-[#104c40] text-white border-b-2 border-b-[#966826]">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Kurikulum &amp; Satuan Pendidikan</p>
            <h1 class="mt-2 font-serif text-3xl sm:text-4xl font-bold text-white">{{ $programPage?->title ?: 'Program Pendidikan Pesantren' }}</h1>
            <p class="mt-2 max-w-2xl text-base text-slate-200 leading-relaxed">{{ $programPage?->subtitle ?: 'Jenjang formal, diniyah, dan tahfidz Al-Qur\'an terpadu.' }}</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-8">
        @if ($programPage)
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8 text-base text-[#334155] leading-relaxed">
                {!! $programPage->content !!}
            </div>

            @if (is_array($programPage->structured_items))
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    @foreach ($programPage->structured_items as $item)
                        <div class="rounded-xl border border-[#E2E8F0] border-t-2 border-t-[#104c40] bg-white p-6">
                            @if (! empty($item['badge']))
                                <span class="text-xs font-bold uppercase tracking-wider text-[#966826]">{{ $item['badge'] }}</span>
                            @endif
                            <h2 class="mt-1.5 font-serif text-xl font-bold text-[#104c40]">{{ $item['title'] ?? '-' }}</h2>
                            <p class="mt-2 text-sm sm:text-base text-[#475569] leading-relaxed">{{ $item['description'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    </div>
</x-layouts.public>
