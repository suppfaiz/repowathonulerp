<x-layouts.public title="Berita & Artikel Pesantren" metaDescription="Kumpulan berita kegiatan, kajian keilmuan, dan artikel inspiratif Pondok Pesantren.">
    <section class="bg-[#104c40] text-white border-b-2 border-b-[#966826]">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Warta Pesantren</p>
            <h1 class="mt-2 font-serif text-3xl sm:text-4xl font-bold text-white">Berita &amp; Artikel Pesantren</h1>
            <p class="mt-2 max-w-2xl text-base text-slate-200 leading-relaxed">Liputan kegiatan akademik, kepesantrenan, tahfidz, dan dakwah masyarakat.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-8">
        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @forelse ($posts as $post)
                <article class="flex flex-col overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
                    @if ($post->cover_image_path)
                        <img src="{{ route('cms.public.media', ['path' => $post->cover_image_path]) }}" alt="{{ $post->title }}" class="h-48 w-full object-cover" loading="lazy" />
                    @endif
                    <div class="flex flex-1 flex-col p-6">
                        <span class="text-xs font-semibold uppercase tracking-wide text-[#64748B]">{{ $post->category ?: 'Berita' }} &bull; {{ $post->published_at?->format('d M Y') }}</span>
                        <h2 class="mt-2 font-serif text-lg font-bold text-[#111827] leading-snug">
                            <a href="{{ route('cms.public.posts.show', $post->slug) }}" class="hover:text-[#104c40] hover:underline">{{ $post->title }}</a>
                        </h2>
                        <p class="mt-2.5 flex-1 text-sm text-[#475569] leading-relaxed">{{ $post->summary }}</p>
                        <a href="{{ route('cms.public.posts.show', $post->slug) }}" class="mt-4 text-sm font-semibold text-[#104c40] hover:underline">Baca selengkapnya &rarr;</a>
                    </div>
                </article>
            @empty
                <p class="text-sm text-[#64748B] md:col-span-3">Belum ada artikel berita terbit.</p>
            @endforelse
        </div>

        <div>
            {{ $posts->links() }}
        </div>
    </div>
</x-layouts.public>
