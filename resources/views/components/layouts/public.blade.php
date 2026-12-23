@props([
    'title' => 'Pondok Pesantren',
    'metaDescription' => null,
    'canonicalUrl' => null,
    'ogType' => 'website',
])

@php
    $settings = app(\App\Modules\SystemSettingsAudit\Services\SettingService::class)->all();
    $pondokName = $settings['pondok.name'] ?? config('app.name', 'Pondok Pesantren');
    $brandName = Str::startsWith($pondokName, 'Pondok Pesantren ') ? Str::after($pondokName, 'Pondok Pesantren ') : $pondokName;
    $pondokAddress = $settings['pondok.address'] ?? '';
    $pondokPhone = $settings['pondok.phone'] ?? '';
    $pondokEmail = $settings['pondok.email'] ?? '';
    $hasLogo = ! empty($settings['branding.logo_path']);
    $hasFavicon = ! empty($settings['branding.favicon_path']);
    $resolvedDescription = $metaDescription ?: "Website resmi {$pondokName}. Informasi profil, program pendidikan, berita, galeri, pengumuman, dan Pendaftaran Santri Baru (PPDB Online).";
    $resolvedCanonical = $canonicalUrl ?: url()->current();

    $navItems = [
        ['label' => 'Beranda', 'url' => url('/'), 'active' => request()->is('/')],
        ['label' => 'Profil', 'url' => url('/profil'), 'active' => request()->is('profil')],
        ['label' => 'Program', 'url' => url('/program'), 'active' => request()->is('program')],
        ['label' => 'Fasilitas', 'url' => url('/fasilitas'), 'active' => request()->is('fasilitas')],
        ['label' => 'Berita', 'url' => url('/berita'), 'active' => request()->is('berita*')],
        ['label' => 'Pengumuman', 'url' => url('/pengumuman'), 'active' => request()->is('pengumuman')],
        ['label' => 'Galeri', 'url' => url('/galeri'), 'active' => request()->is('galeri')],
        ['label' => 'Kontak', 'url' => url('/kontak'), 'active' => request()->is('kontak')],
    ];
@endphp

<!DOCTYPE html>
<html lang="id" class="motion-safe:scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#122b4b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $pondokName }}</title>
    <meta name="description" content="{{ $resolvedDescription }}">
    <link rel="canonical" href="{{ $resolvedCanonical }}">
    <meta property="og:title" content="{{ $title }} — {{ $pondokName }}">
    <meta property="og:description" content="{{ $resolvedDescription }}">
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:url" content="{{ $resolvedCanonical }}">
    @if ($hasFavicon && Route::has('branding.asset'))
        <link rel="icon" href="{{ route('branding.asset', 'favicon') }}">
    @else
        <link rel="icon" href="{{ asset('images/pesantren/emblem.svg') }}">
    @endif
    @if (public_path() !== base_path('public'))
        {{-- The separate cPanel document root may still contain the previous public stylesheet. --}}
        @vite(['resources/css/app.css', 'resources/js/public.js'])
        <style>{!! file_get_contents(resource_path('css/public.css')) !!}</style>
    @else
        @vite(['resources/css/app.css', 'resources/css/public.css', 'resources/js/public.js'])
    @endif
    <style>.public-site { --site-sky: url("{{ Vite::asset('resources/images/dashboard-sky.svg') }}"); }</style>
</head>
<body class="public-site flex min-h-screen flex-col antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:z-50 focus:bg-white focus:p-4">Lewati navigasi</a>
    <header class="site-header">
        <div class="site-width header-inner">
            <a href="{{ route('home') }}" class="brand" aria-label="{{ $pondokName }}">
                <img src="{{ $hasLogo && Route::has('branding.asset') ? route('branding.asset', 'logo') : asset('images/pesantren/emblem.svg') }}"
                    width="52" height="54" alt="">
                <span>
                    @if ($brandName !== $pondokName)
                        <small>Pondok Pesantren</small>
                    @endif
                    {{ $brandName }}
                </span>
            </a>
            <nav aria-label="Navigasi utama" class="desktop-links">
                @foreach ($navItems as $item)
                    <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @endforeach
            </nav>
            <div class="header-actions">
                <a class="site-button solid" href="{{ route('ppdb.public.landing') }}">
                    PPDB Online <x-icon name="arrow-up-right" class="size-4" />
                </a>
                <details class="menu-mobile">
                    <summary aria-label="Menu navigasi">
                        <x-icon name="menu" class="size-6" /><x-icon name="x" class="size-6" />
                    </summary>
                    <nav aria-label="Navigasi seluler">
                        @foreach ($navItems as $item)
                            <a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                        @endforeach
                        <a href="{{ route('ppdb.public.landing') }}" @if(request()->is('ppdb')) aria-current="page" @endif>PPDB Online</a>
                        <a href="{{ route('ppdb.public.status') }}" @if(request()->is('ppdb/cek-status')) aria-current="page" @endif>Cek Status PPDB</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main id="konten" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="site-footer text-white">
        <div class="site-width grid gap-10 py-12 md:grid-cols-[1.5fr_1fr_1fr]">
            <div>
                <h2 class="text-xl font-semibold">{{ $pondokName }}</h2>
                @if ($pondokAddress)
                    <p class="mt-3 text-sm text-white/80">{{ $pondokAddress }}</p>
                @endif
                @if ($pondokPhone)
                    <a class="mt-3 flex items-center gap-2 text-sm" href="tel:{{ preg_replace('/[^0-9+]/', '', $pondokPhone) }}">
                        <x-icon name="phone" class="size-4" /> {{ $pondokPhone }}
                    </a>
                @endif
                @if ($pondokEmail)
                    <a class="mt-3 flex items-center gap-2 text-sm" href="mailto:{{ $pondokEmail }}">
                        <x-icon name="mail" class="size-4" /> {{ $pondokEmail }}
                    </a>
                @endif
            </div>
            <div>
                <h3 class="eyebrow">Informasi Pondok</h3>
                <ul class="mt-4 space-y-3 text-sm text-white/85">
                    <li><a href="{{ route('cms.public.profile') }}">Profil dan sejarah</a></li>
                    <li><a href="{{ route('cms.public.programs') }}">Program pendidikan</a></li>
                    <li><a href="{{ route('cms.public.facilities') }}">Fasilitas dan asrama</a></li>
                    <li><a href="{{ route('cms.public.contact') }}">Kontak dan lokasi</a></li>
                </ul>
            </div>
            <div>
                <h3 class="eyebrow">Layanan</h3>
                <ul class="mt-4 space-y-3 text-sm text-white/85">
                    <li><a href="{{ route('ppdb.public.landing') }}">Informasi PPDB Online</a></li>
                    <li><a href="{{ route('ppdb.public.status') }}">Cek status pendaftaran</a></li>
                    <li><a href="{{ route('cms.public.announcements') }}">Pengumuman</a></li>
                </ul>
            </div>
        </div>
        <div class="site-width border-t border-white/15 py-5 text-xs text-white/75">
            &copy; {{ date('Y') }} {{ $pondokName }}. Seluruh hak cipta dilindungi.
        </div>
    </footer>
</body>
</html>
