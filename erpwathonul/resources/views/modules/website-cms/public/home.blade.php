@php
    $profil = $pages->get('profil');
    $visiMisi = $pages->get('visi-misi');
    $sambutan = $pages->get('sambutan-pengasuh');
    $struktur = $pages->get('struktur-organisasi');
    $fasilitas = $pages->get('fasilitas');
    $pondokName = app(\App\Modules\SystemSettingsAudit\Services\SettingService::class)->get('pondok.name', config('app.name'));
    $headline = $profil?->subtitle ?: 'Membina Generasi Berilmu, Berakhlak Karimah, dan Mandiri';
    $slides = [
        ['hero-masjid', 'Masjid Utama Pesantren'],
        ['tahfidz-kajian', 'Halaqah Tahfidz dan Kajian Kitab'],
        ['asrama-kampus', 'Lingkungan Asrama Santri'],
    ];
    $pillars = [
        ['graduation-cap', 'Pendidikan Formal', 'Jenjang MI, MTs, dan MA', 'cms.public.programs'],
        ['book-open', 'Madrasah Diniyah', 'Kajian kitab kuning', 'cms.public.programs'],
        ['book-heart', 'Tahfidz Al-Qur’an', 'Hafalan dan murojaah', 'cms.public.programs'],
        ['school', 'Asrama Santri', 'Pendampingan 24 jam', 'cms.public.facilities'],
    ];
    $unitCount = $educationUnits->count();
@endphp

<x-layouts.public :title="$profil?->meta_title ?: 'Beranda Pesantren'" :metaDescription="$profil?->meta_description">
    <section class="campus-hero" aria-labelledby="home-title">
        <div class="campus-photos">
            @foreach ($slides as [$photo, $caption])
                <img src="{{ asset('images/pesantren/'.$photo.'.webp') }}" alt="{{ $caption }}"
                    @if ($loop->first) fetchpriority="high" @else loading="lazy" hidden @endif>
            @endforeach
        </div>
        <div class="site-width hero-inner">
            <div class="hero-message">
                <p class="eyebrow hero-label">{{ $pondokName }}</p>
                <h1 id="home-title">
                    @if (str_contains($headline, ', dan '))
                        {{ Str::beforeLast($headline, ', dan ') }}, <em>dan {{ Str::afterLast($headline, ', dan ') }}</em>
                    @else
                        {{ $headline }}
                    @endif
                </h1>
                <p class="hero-summary">{{ $profil?->summary ?: 'Pendidikan Islam terpadu yang memadukan sekolah formal, kajian kitab kuning, dan tahfidz Al-Qur’an.' }}</p>
                <div class="hero-actions">
                    <a class="site-button gold" href="{{ route($canRegister ? 'ppdb.public.form' : 'ppdb.public.landing') }}">
                        {{ $canRegister ? 'Daftar Santri Baru' : 'Informasi PPDB' }} <x-icon name="arrow-right" />
                    </a>
                    <a class="site-button translucent" href="{{ route('cms.public.profile') }}">
                        <x-icon name="book-open" class="size-[18px]" /> Profil Pondok
                    </a>
                </div>
            </div>
            <div class="photo-bar" hidden>
                <div class="photo-controls" role="group" aria-label="Foto lingkungan pondok">
                    <button type="button" aria-label="Foto sebelumnya" data-step="-1"><x-icon name="arrow-left" /></button>
                    <button type="button" aria-label="Foto berikutnya" data-step="1"><x-icon name="arrow-right" /></button>
                    <span data-index>01</span>
                    <span class="photo-track"><span></span></span>
                    <span class="text-white/75">{{ sprintf('%02d', count($slides)) }}</span>
                </div>
                <a href="{{ route('cms.public.gallery') }}" class="photo-caption">
                    <x-icon name="map-pin" class="size-4 shrink-0" />
                    <span aria-live="polite">{{ $slides[0][1] }}</span>
                </a>
            </div>
        </div>
    </section>

    <nav class="pillar-strip" aria-label="Pendidikan dan pengasuhan">
        <div class="site-width pillars">
            @foreach ($pillars as [$icon, $title, $description, $destination])
                <a href="{{ route($destination) }}">
                    <span class="pillar-icon"><x-icon :name="$icon" class="size-7" stroke-width="1.65" /></span>
                    <span><strong>{{ $title }}</strong><small>{{ $description }}</small></span>
                </a>
            @endforeach
        </div>
    </nav>

    <section class="site-width learning">
        <img class="learning-photo" src="{{ asset('images/pesantren/tahfidz-kajian.webp') }}" alt="Santri mengaji bersama di pendopo" loading="lazy" width="1264" height="848">
        <div>
            <p class="eyebrow section-label">Kehidupan Santri</p>
            <h2>Belajar dan tumbuh bersama di pesantren</h2>
            <div class="study-tabs">
                <div role="tablist" aria-label="Kegiatan santri" hidden>
                    @foreach (['Kurikulum Terpadu', 'Tahfidz & Kitab', 'Ritme Harian'] as $label)
                        <button type="button" role="tab" id="tab-{{ $loop->index }}" aria-controls="study-{{ $loop->index }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div id="study-0">
                    <p>Di pagi hari, santri belajar di sekolah formal. Sore harinya, mereka mendalami ilmu agama di Madrasah Diniyah. Di asrama, santri berlatih menggunakan bahasa Arab dan Inggris dalam percakapan sehari-hari.</p>
                </div>
                <div id="study-1">
                    <p>Santri menambah hafalan melalui setoran ziyadah dan mengulangnya saat murojaah. Pembimbing mencatat tajwid dan kelancaran bacaan. Kajian kitab kuning mencakup nahwu, sharaf, fikih, dan akhlak.</p>
                </div>
                <div id="study-2">
                    <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                        <dt>04.00 – 06.30</dt><dd>Subuh berjamaah dan halaqah Al-Qur’an</dd>
                        <dt>07.00 – 14.00</dt><dd>Sekolah atau madrasah formal</dd>
                        <dt>15.30 – 17.30</dt><dd>Madrasah Diniyah dan kitab kuning</dd>
                        <dt>18.00 – 21.30</dt><dd>Salat berjamaah dan tahfidz malam</dd>
                    </dl>
                </div>
            </div>
            <a class="text-link" href="{{ route('cms.public.programs') }}">Jelajahi program pendidikan <x-icon name="arrow-right" class="size-4" /></a>
        </div>
    </section>

    <section class="bg-[#104c40] text-white">
        <div class="site-width flex flex-wrap items-center justify-between gap-6 py-10">
            <div>
                <p class="eyebrow">Penerimaan Santri Baru</p>
                <h2 class="mt-2 font-serif text-2xl font-semibold">{{ $activeWave?->name ?? 'Pendaftaran belum dibuka' }}</h2>
                @if ($canRegister)
                    <p class="mt-3 flex items-center gap-2 text-sm"><x-icon name="calendar" class="size-4" />
                        {{ $activeWave->start_date->locale('id')->translatedFormat('j M Y') }} – {{ $activeWave->end_date->locale('id')->translatedFormat('j M Y') }}
                    </p>
                @elseif ($activeWave)
                    <p class="mt-2">{{ $quotaFull ? 'Kuota gelombang ini sudah penuh.' : 'Belum ada unit pendidikan yang tersedia.' }}</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-3">
                <a class="site-button gold" href="{{ route('ppdb.public.landing') }}">Informasi PPDB <x-icon name="arrow-right" class="size-4" /></a>
                <a class="site-button translucent" href="{{ route('ppdb.public.status') }}">Cek Status</a>
            </div>
        </div>
    </section>

    {{-- Sambutan Pengasuh, Dewan Pimpinan & Visi Misi --}}
    @if ($sambutan || $struktur || $visiMisi)
        <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 items-stretch">
                @if ($sambutan || $struktur)
                    <div class="{{ $visiMisi ? 'lg:col-span-7' : 'lg:col-span-12' }} rounded-xl border border-[#E2E8F0] bg-white p-7 sm:p-9 flex flex-col justify-between">
                        <div>
                            @if ($sambutan)
                                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#966826]">Sambutan Pengasuh</p>
                                <h2 class="mt-2 font-serif text-2xl sm:text-[28px] font-bold text-[#104c40]">{{ $sambutan->title }}</h2>
                                <div class="mt-5 border-l-2 border-[#966826] pl-5 text-base text-[#334155] leading-relaxed space-y-3">
                                    {!! $sambutan->content !!}
                                </div>
                            @endif

                            @if ($struktur && ! empty($struktur->structured_items))
                                <div class="mt-7 border-t border-slate-200 pt-6">
                                    <p class="text-xs font-bold uppercase tracking-wider text-[#64748B]">Dewan Pengasuh &amp; Pimpinan Unit</p>
                                    <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @foreach (array_slice($struktur->structured_items, 0, 4) as $leader)
                                            <div class="rounded-lg border border-[#E2E8F0] bg-[#f8f8f3] px-4 py-3">
                                                <p class="text-xs font-semibold text-[#966826]">{{ $leader['role'] ?? '' }}</p>
                                                <p class="mt-0.5 text-sm font-bold text-[#104c40]">{{ $leader['name'] ?? '' }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="mt-6 pt-4 border-t border-slate-100">
                            <a href="{{ url('/profil') }}" class="text-sm font-semibold text-[#104c40] hover:underline">
                                Sejarah Berdiri &amp; Struktur Organisasi Lengkap &rarr;
                            </a>
                        </div>
                    </div>
                @endif

                @if ($visiMisi)
                    <div class="{{ $sambutan || $struktur ? 'lg:col-span-5' : 'lg:col-span-12' }} rounded-xl bg-[#104c40] p-7 sm:p-9 text-white flex flex-col justify-between">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#f4d397]">Arah Pendidikan</p>
                            <h2 class="mt-2 font-serif text-2xl sm:text-[28px] font-bold text-white">{{ $visiMisi->title }}</h2>
                            <p class="mt-3.5 text-sm sm:text-base text-slate-200 leading-relaxed">{{ $visiMisi->summary }}</p>
                            @if ($visiMisi->content)
                                <div class="mt-5 border-t border-white/15 pt-5 text-sm text-slate-200 leading-relaxed space-y-2.5 [&_h3]:text-xs [&_h3]:font-bold [&_h3]:uppercase [&_h3]:tracking-wider [&_h3]:text-[#f4d397] [&_ul]:list-disc [&_ul]:pl-5 [&_ul]:space-y-1.5">
                                    {!! $visiMisi->content !!}
                                </div>
                            @endif
                        </div>
                        <div class="mt-7 pt-4 border-t border-white/15">
                            <a href="{{ url('/profil') }}" class="text-sm font-semibold text-[#f4d397] hover:underline">
                                Lihat Profil Lengkap Pondok &rarr;
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Jenjang Pendidikan --}}
    @if ($educationUnits->isNotEmpty())
        <section class="border-y border-[#E2E8F0] bg-white py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#966826]">Satuan Pendidikan</p>
                        <h2 class="mt-1.5 font-serif text-2xl sm:text-[28px] font-bold text-[#104c40]">Jenjang &amp; Program Pendidikan</h2>
                    </div>
                    <a href="{{ url('/program') }}" class="text-sm font-semibold text-[#104c40] hover:underline whitespace-nowrap">Semua Program &rarr;</a>
                </div>

                <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-6">
                    @foreach ($educationUnits as $unit)
                        @php
                            $colSpanClass = match (true) {
                                $unitCount === 5 && $loop->index >= 3 => 'lg:col-span-3',
                                $unitCount === 4 => 'lg:col-span-3',
                                $unitCount === 2 => 'lg:col-span-3',
                                $unitCount === 1 => 'lg:col-span-6',
                                default => 'lg:col-span-2',
                            };
                        @endphp
                        <div class="{{ $colSpanClass }} rounded-lg border border-[#E2E8F0] border-t-2 border-t-[#104c40] bg-[#f8f8f3] p-6">
                            <p class="text-xs font-semibold uppercase tracking-wider text-[#64748B]">{{ $unit->category }}</p>
                            <h3 class="mt-2 font-serif text-lg font-bold text-[#104c40]">{{ $unit->name }}</h3>
                            <p class="mt-2 text-sm text-[#475569] leading-relaxed">{{ $unit->description }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Lingkungan Asrama & Fasilitas Kampus --}}
    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 items-center gap-8 lg:grid-cols-12 rounded-xl border border-[#E2E8F0] bg-white p-6 sm:p-8 shadow-sm">
            <div class="lg:col-span-6 space-y-5">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#966826]">Lingkungan Kondusif</p>
                    <h2 class="mt-1.5 font-serif text-2xl sm:text-[28px] font-bold text-[#104c40]">
                        {{ $fasilitas?->title ?: 'Asrama & Fasilitas Pesantren' }}
                    </h2>
                    <p class="mt-2.5 text-sm sm:text-base text-[#475569] leading-relaxed">
                        {{ $fasilitas?->summary ?: 'Lingkungan belajar, ibadah, dan asrama putra-putri terpisah yang bersih, aman, dan didampingi musyrif.' }}
                    </p>
                </div>

                @if ($fasilitas && ! empty($fasilitas->structured_items))
                    <div class="space-y-3">
                        @foreach (array_slice($fasilitas->structured_items, 0, 3) as $fac)
                            <div class="rounded-lg border border-[#E2E8F0] bg-[#f8f8f3] p-4">
                                <h3 class="text-sm sm:text-base font-bold text-[#104c40]">{{ $fac['title'] ?? '-' }}</h3>
                                <p class="mt-1 text-sm text-[#475569] leading-relaxed">{{ $fac['description'] ?? '' }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="pt-1">
                    <a href="{{ url('/fasilitas') }}" class="text-sm font-semibold text-[#104c40] hover:underline">
                        Lihat Seluruh Fasilitas Pondok &rarr;
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6">
                <figure class="overflow-hidden rounded-lg border border-[#E2E8F0]">
                    <img src="{{ asset('images/pesantren/asrama-kampus.webp') }}"
                        alt="Lingkungan gedung asrama dan taman kampus pondok pesantren"
                        class="h-72 sm:h-96 w-full object-cover" loading="lazy" />
                    <figcaption class="bg-[#f8f8f3] px-4 py-3 text-xs sm:text-sm font-medium text-[#475569] border-t border-[#E2E8F0]">
                        Kompleks asrama santri yang tertata asri dengan pendampingan pembina asrama.
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    {{-- Warta Pondok & Maklumat --}}
    <section class="border-t border-[#E2E8F0] bg-white py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <div class="flex items-end justify-between border-b border-[#E2E8F0] pb-3.5">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#966826]">Warta Pesantren</p>
                            <h2 class="mt-1 font-serif text-2xl sm:text-[26px] font-bold text-[#104c40]">Berita &amp; Artikel</h2>
                        </div>
                        <a href="{{ url('/berita') }}" class="text-sm font-semibold text-[#104c40] hover:underline whitespace-nowrap">Semua Berita &rarr;</a>
                    </div>

                    <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                        @forelse ($featuredNews as $news)
                            @php
                                $spanFull = $featuredNews->count() % 2 === 1 && $loop->first;
                            @endphp
                            <article class="{{ $spanFull ? 'sm:col-span-2' : '' }} rounded-lg border border-[#E2E8F0] bg-[#f8f8f3] overflow-hidden">
                                @if ($news->cover_image_path)
                                    <img src="{{ route('cms.public.media', ['path' => $news->cover_image_path]) }}"
                                        alt="{{ $news->title }}" class="h-52 w-full object-cover" loading="lazy" />
                                @endif
                                <div class="p-6">
                                    <p class="text-xs font-medium uppercase tracking-wide text-[#64748B]">
                                        {{ $news->category ?: 'Berita' }} &bull; {{ $news->published_at?->locale('id')->translatedFormat('j M Y') }}
                                    </p>
                                    <h3 class="mt-2 font-serif text-lg sm:text-xl font-bold text-[#111827] leading-snug">
                                        <a href="{{ route('cms.public.posts.show', $news->slug) }}" class="hover:text-[#104c40] hover:underline">
                                            {{ $news->title }}
                                        </a>
                                    </h3>
                                    <p class="mt-2.5 text-sm text-[#475569] leading-relaxed line-clamp-3">{{ $news->summary }}</p>
                                    <a href="{{ route('cms.public.posts.show', $news->slug) }}" class="mt-4 inline-block text-sm font-semibold text-[#104c40] hover:underline">
                                        Baca Selengkapnya &rarr;
                                    </a>
                                </div>
                            </article>
                        @empty
                            <p class="text-sm text-[#64748B]">Belum ada berita diterbitkan.</p>
                        @endforelse
                    </div>
                </div>

                <div>
                    <div class="flex items-end justify-between border-b border-[#E2E8F0] pb-3.5">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#966826]">Informasi Resmi</p>
                            <h2 class="mt-1 font-serif text-2xl sm:text-[26px] font-bold text-[#104c40]">Pengumuman</h2>
                        </div>
                        <a href="{{ url('/pengumuman') }}" class="text-sm font-semibold text-[#104c40] hover:underline whitespace-nowrap">Semua &rarr;</a>
                    </div>
                    <div class="mt-6 divide-y divide-[#E2E8F0] rounded-lg border border-[#E2E8F0] bg-[#f8f8f3]">
                        @forelse ($announcements as $item)
                            <div class="p-5">
                                <p class="text-xs font-medium text-[#64748B]">{{ $item->published_at?->locale('id')->translatedFormat('j M Y') }}</p>
                                <h3 class="mt-1.5 text-base font-bold text-[#104c40] leading-snug"><a class="hover:underline" href="{{ route('cms.public.announcements') }}#info-{{ $item->public_id }}">{{ $item->title }}</a></h3>
                                <p class="mt-1.5 text-sm text-[#475569] leading-relaxed">{{ $item->summary }}</p>
                            </div>
                        @empty
                            <p class="p-5 text-sm text-[#64748B]">Belum ada pengumuman aktif.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Galeri Tambahan dari CMS (bila sudah diisi Admin) --}}
    @if ($galleryItems->isNotEmpty())
        <section class="border-t border-[#E2E8F0] bg-[#f8f8f3] py-14">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#966826]">Dokumentasi</p>
                        <h2 class="mt-1 font-serif text-2xl sm:text-[28px] font-bold text-[#104c40]">Galeri Kegiatan</h2>
                    </div>
                    <a href="{{ url('/galeri') }}" class="text-sm font-semibold text-[#104c40] hover:underline">Lihat Galeri &rarr;</a>
                </div>
                <div class="mt-7 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($galleryItems as $item)
                        <figure class="overflow-hidden rounded-lg border border-[#E2E8F0] bg-white">
                            <img src="{{ route('cms.public.media', ['path' => $item->image_path]) }}"
                                alt="{{ $item->title }}" class="h-52 w-full object-cover" loading="lazy" />
                            <figcaption class="p-4 text-sm font-medium text-[#111827]">{{ $item->title }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

</x-layouts.public>
