<x-layouts.public :title="$post->meta_title ?: $post->title" :metaDescription="$post->meta_description ?: $post->summary" ogType="article">
    <article class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="mb-7">
            <a href="{{ url('/berita') }}" class="text-sm font-semibold text-[#104c40] hover:underline">&larr; Kembali ke Berita</a>
            <div class="mt-4 flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-wide text-[#64748B]">
                <span class="text-[#966826]">{{ $post->category ?: 'Berita' }}</span>
                <span>&bull;</span>
                <span>{{ $post->published_at?->format('d M Y H:i') }}</span>
                @if ($post->author)
                    <span>&bull;</span>
                    <span>Oleh {{ $post->author->name }}</span>
                @endif
            </div>
            <h1 class="mt-2 font-serif text-3xl font-bold text-[#104c40] sm:text-4xl leading-snug">{{ $post->title }}</h1>
            @if ($post->summary)
                <p class="mt-3 text-base text-[#475569] leading-relaxed">{{ $post->summary }}</p>
            @endif
        </div>

        @if ($post->cover_image_path)
            <div class="mb-7 overflow-hidden rounded-xl border border-[#E2E8F0]">
                <img src="{{ route('cms.public.media', ['path' => $post->cover_image_path]) }}" alt="{{ $post->title }}" class="max-h-96 w-full object-cover" />
            </div>
        @endif

        <div class="rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8 text-base text-[#1F2937] leading-relaxed space-y-4">
            {!! $post->content !!}
        </div>
    </article>
</x-layouts.public>
