<x-layouts.public title="Pengumuman Resmi Pesantren" metaDescription="Pengumuman resmi kalender pendidikan, PPDB, dan edaran wali santri Pondok Pesantren.">
    <section class="bg-[#104c40] text-white border-b-2 border-b-[#966826]">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Maklumat &amp; Edaran</p>
            <h1 class="mt-2 font-serif text-3xl sm:text-4xl font-bold text-white">Pengumuman Resmi</h1>
            <p class="mt-2 max-w-2xl text-base text-slate-200 leading-relaxed">Informasi resmi terkait pendaftaran santri baru, agenda madrasah, dan edaran wali santri.</p>
        </div>
    </section>

    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6 lg:px-8 space-y-5">
        @forelse ($announcements as $item)
            <article id="info-{{ $item->public_id }}" class="scroll-mt-28 rounded-xl border border-[#E2E8F0] border-l-4 border-l-[#104c40] bg-white p-6 sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span class="font-bold uppercase tracking-wider text-[#966826]">{{ $item->category ?: 'Pengumuman' }}</span>
                    <span class="font-medium text-[#64748B]">{{ $item->published_at?->format('d M Y') }}</span>
                </div>
                <h2 class="mt-2 font-serif text-xl font-bold text-[#104c40]">{{ $item->title }}</h2>
                @if ($item->summary)
                    <p class="mt-2 text-sm font-medium text-[#475569]">{{ $item->summary }}</p>
                @endif
                <div class="mt-3 text-sm sm:text-base text-[#334155] leading-relaxed space-y-2">{!! $item->content !!}</div>
            </article>
        @empty
            <div class="rounded-xl border border-[#E2E8F0] bg-white p-8 text-center text-sm text-[#64748B]">
                Belum ada pengumuman aktif saat ini.
            </div>
        @endforelse

        <div>
            {{ $announcements->links() }}
        </div>
    </div>
</x-layouts.public>
