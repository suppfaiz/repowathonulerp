<x-layouts.public :title="$facilityPage?->meta_title ?: 'Fasilitas Pesantren'" :metaDescription="$facilityPage?->meta_description">
    <section class="bg-[#104c40] text-white border-b-2 border-b-[#966826]">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Sarana &amp; Prasarana</p>
            <h1 class="mt-2 font-serif text-3xl sm:text-4xl font-bold text-white">{{ $facilityPage?->title ?: 'Fasilitas Pesantren' }}</h1>
            <p class="mt-2 max-w-2xl text-base text-slate-200 leading-relaxed">{{ $facilityPage?->subtitle ?: 'Sarana prasarana pendidikan, ibadah, dan pengasuhan santri.' }}</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-8">
        <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8">
            <div class="lg:col-span-6 text-base text-[#334155] leading-relaxed space-y-3">
                @if ($facilityPage)
                    {!! $facilityPage->content !!}
                @endif
            </div>
            <div class="lg:col-span-6">
                <img src="{{ asset('images/pesantren/asrama-kampus.webp') }}" alt="Lingkungan asrama dan fasilitas pesantren" class="h-64 sm:h-72 w-full rounded-lg object-cover border border-[#E2E8F0]" loading="lazy" />
            </div>
        </div>

        @if ($facilityPage && is_array($facilityPage->structured_items))
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                @foreach ($facilityPage->structured_items as $item)
                    <div class="rounded-xl border border-[#E2E8F0] border-t-2 border-t-[#104c40] bg-white p-6">
                        <h2 class="font-serif text-lg font-bold text-[#104c40]">{{ $item['title'] ?? '-' }}</h2>
                        <p class="mt-2 text-sm text-[#475569] leading-relaxed">{{ $item['description'] ?? '' }}</p>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.public>
