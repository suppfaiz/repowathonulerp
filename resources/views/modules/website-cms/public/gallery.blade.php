<x-layouts.public title="Galeri Foto Pesantren" metaDescription="Dokumentasi visual kegiatan belajar, tahfidz, asrama, dan fasilitas Pondok Pesantren.">
    <section class="page-cover text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-xs font-bold uppercase tracking-[0.16em] site-light">Dokumentasi Kampus</p>
            <h1 class="mt-2 text-3xl sm:text-4xl font-bold text-white">Galeri Foto Pesantren</h1>
            <p class="mt-2 max-w-2xl text-base text-slate-200 leading-relaxed">Dokumentasi suasana kegiatan santri, kajian kitab, asrama, dan sarana pembelajaran pondok.</p>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 space-y-8">
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($items as $item)
                <figure class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
                    <img src="{{ route('cms.public.media', ['path' => $item->image_path]) }}" alt="{{ $item->title }}" class="h-56 w-full object-cover" loading="lazy" />
                    <figcaption class="p-5">
                        <span class="text-xs font-semibold uppercase tracking-wider site-accent">{{ $item->category ?: 'Kegiatan' }}</span>
                        <h2 class="mt-1 text-base font-bold site-ink">{{ $item->title }}</h2>
                        @if ($item->caption)
                            <p class="mt-1.5 text-sm text-[#475569] leading-relaxed">{{ $item->caption }}</p>
                        @endif
                    </figcaption>
                </figure>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 grid grid-cols-1 gap-6 md:grid-cols-3">
                    <figure class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
                        <img src="{{ asset('images/pesantren/hero-masjid.webp') }}" alt="Masjid Utama Pesantren" class="h-56 w-full object-cover" loading="lazy" />
                        <figcaption class="p-5">
                            <span class="text-xs font-semibold uppercase tracking-wider site-accent">Kampus</span>
                            <h2 class="mt-1 text-base font-bold site-ink">Masjid &amp; Halaman Utama</h2>
                        </figcaption>
                    </figure>
                    <figure class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
                        <img src="{{ asset('images/pesantren/tahfidz-kajian.webp') }}" alt="Halaqah Tahfidz dan Kajian Kitab" class="h-56 w-full object-cover" loading="lazy" />
                        <figcaption class="p-5">
                            <span class="text-xs font-semibold uppercase tracking-wider site-accent">Akademik</span>
                            <h2 class="mt-1 text-base font-bold site-ink">Kajian Kitab &amp; Tahfidz</h2>
                        </figcaption>
                    </figure>
                    <figure class="overflow-hidden rounded-xl border border-[#E2E8F0] bg-white">
                        <img src="{{ asset('images/pesantren/asrama-kampus.webp') }}" alt="Kompleks Asrama Santri" class="h-56 w-full object-cover" loading="lazy" />
                        <figcaption class="p-5">
                            <span class="text-xs font-semibold uppercase tracking-wider site-accent">Asrama</span>
                            <h2 class="mt-1 text-base font-bold site-ink">Lingkungan Asrama Santri</h2>
                        </figcaption>
                    </figure>
                </div>
            @endforelse
        </div>

        <div>
            {{ $items->links() }}
        </div>
    </div>
</x-layouts.public>
