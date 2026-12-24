@props([
    'title' => 'Dashboard',
    'breadcrumbs' => [],
    'dashboardSummary' => null,
])

@php
    $user = auth()->user();
    $settings = app(\App\Modules\SystemSettingsAudit\Services\SettingService::class)->all();
    $pondokShort = $settings['pondok.short_name'] ?? 'ERP Pesantren';
    $timezone = $settings['pondok.timezone'] ?? 'Asia/Jakarta';
    $logoUrl = ! empty($settings['branding.logo_path']) ? route('branding.asset', 'logo') : route('branding.emblem');
    $hasFavicon = ! empty($settings['branding.favicon_path']);
    $navigation = $user ? app(\App\Support\Navigation\SidebarRegistry::class)->forUser($user) : [];
    $mobile = app(\App\Support\Navigation\MobileNavigation::class)->fromSections($navigation);
    $initials = Str::upper(collect(preg_split('/\s+/', trim($user?->name ?? '')))->take(2)->map(fn ($word) => Str::substr($word, 0, 1))->join(''));
    $primaryRoleName = $user?->roles->first()?->name ?? 'Pengguna';
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" media="(max-width: 1023px)" content="{{ $dashboardSummary ? '#112e55' : '#ffffff' }}">
    {{-- Register before the first paint, including when the Vite files are still loading. --}}
    <style id="mobile-transitions" media="screen and (width < 64rem) and (prefers-reduced-motion: no-preference)">
        @view-transition { navigation: auto; }
    </style>
    <script>
        // Match the slide to browser history and to the left-to-right order of tabs.
        window.addEventListener('pagereveal', event => {
            const activation = window.navigation?.activation;
            if (!event.viewTransition || !activation?.from?.url) return;

            const links = [...document.querySelectorAll('.phone-dock a')];
            const from = links.findIndex(link => link.href === activation.from.url);
            const to = links.findIndex(link => link.hasAttribute('aria-current'));
            const back = activation.navigationType === 'traverse'
                ? activation.from.index > activation.entry.index
                : to >= 0 && from > to;
            document.documentElement.toggleAttribute('data-back', back);
        });
    </script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $pondokShort }}</title>
    <link rel="icon" href="{{ $hasFavicon ? route('branding.asset', 'favicon') : route('branding.emblem') }}">
    @if (public_path() !== base_path('public'))
        {{-- On split cPanel installations the public copy can lag behind the Git release.
             Load these two small, import-free modules from the same release as the templates. --}}
        @vite(['resources/css/app.css', 'resources/css/mobile.css'])
        @unless (request()->hasHeader('X-Livewire-Navigate'))
            <script type="module">{!! file_get_contents(resource_path('js/app.js')) !!}</script>
            <script type="module">{!! file_get_contents(resource_path('js/mobile.js')) !!}</script>
        @endunless
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/mobile.css', 'resources/js/mobile.js'])
    @endif
    @livewireStyles
</head>
<body class="erp-app min-h-screen bg-[#F8FAFC] text-[#111827] antialiased">
    <x-ui.toast-container />
    <x-ui.confirm-dialog />

    <div class="flex min-h-screen">
        @include('components.layouts.desktop-navigation')

        {{-- Main Column --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top Navigation Bar --}}
            <header class="desk-bar sticky top-0 z-20 hidden items-center justify-between border-b border-slate-200 bg-white lg:flex">
                <div class="flex min-w-0 items-center gap-3">
                    {{-- Breadcrumbs --}}
                    <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-1.5 text-xs sm:text-sm">
                        <a wire:navigate href="{{ route('dashboard') }}" class="font-medium text-[#64748B] hover:text-[#142B4B]">Beranda</a>
                        @foreach ($breadcrumbs as $crumb)
                            <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-[#64748B]" />
                            @if (!empty($crumb['url']))
                                <a href="{{ $crumb['url'] }}" class="truncate font-medium text-[#64748B] hover:text-[#142B4B]">{{ $crumb['label'] }}</a>
                            @else
                                <span class="truncate font-semibold text-[#111827]">{{ $crumb['label'] }}</span>
                            @endif
                        @endforeach
                    </nav>
                </div>

                <div class="flex shrink-0 items-center gap-5" x-data="{ userMenu: false }" @keydown.escape="userMenu = false; $refs.profile.focus()">
                    @if (Route::has('home'))
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="desk-public">
                            <x-icon name="globe" class="size-4" /> Website Publik
                            <x-icon name="arrow-up-right" class="size-3.5" />
                        </a>
                    @endif

                    <div class="relative">
                        <button type="button" class="desk-account" x-ref="profile" @click="userMenu = !userMenu" :aria-expanded="userMenu">
                            <span class="desk-avatar">{{ $initials }}</span>
                            <span class="max-w-48 truncate">{{ $user?->name }}</span>
                            <x-icon name="chevron-down" class="size-4 text-slate-500 transition-transform" x-bind:class="userMenu && 'rotate-180'" />
                        </button>

                        <div
                            x-show="userMenu"
                            x-transition.opacity.duration.140ms
                            x-cloak
                            @click.outside="userMenu = false"
                            class="absolute right-0 mt-2 w-56 rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] py-1.5 shadow-lg"
                        >
                            <div class="border-b border-[#E2E8F0] px-4 py-2">
                                <p class="truncate text-xs font-semibold text-[#111827]">{{ $user?->name }}</p>
                                <p class="truncate text-[11px] text-[#64748B]">{{ $user?->email ?? $user?->username }}</p>
                                <p class="mt-1 text-xs text-slate-600">{{ $user?->roles->pluck('name')->join(', ') ?: $primaryRoleName }}</p>
                            </div>
                            <a wire:navigate href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-[#111827] hover:bg-[#F8FAFC]">
                                <x-icon name="user" class="h-4 w-4 text-[#64748B]" />
                                Profil Saya
                            </a>
                            <a href="{{ route('profile.password.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-[#111827] hover:bg-[#F8FAFC]">
                                <x-icon name="lock" class="h-4 w-4 text-[#64748B]" />
                                Ubah Kata Sandi
                            </a>
                            <a href="{{ route('profile.mfa.edit') }}" class="flex items-center gap-2 px-4 py-2 text-sm text-[#111827] hover:bg-[#F8FAFC]">
                                <x-icon name="key-round" class="h-4 w-4 text-[#64748B]" />
                                Keamanan MFA
                            </a>
                            <div class="my-1 border-t border-[#E2E8F0]"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm font-medium text-[#DC2626] hover:bg-[#FEE2E2]/40">
                                    <x-icon name="log-out" class="h-4 w-4" />
                                    Keluar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            @unless ($dashboardSummary)
                <header class="phone-bar lg:hidden">
                    <a href="{{ collect($breadcrumbs)->reverse()->first(fn ($crumb) => ! empty($crumb['url']))['url'] ?? route('dashboard') }}" aria-label="Kembali">
                        <x-icon name="chevron-left" />
                    </a>
                    <strong class="truncate">{{ $title }}</strong>
                    <button type="button" data-open="app-menu" data-search aria-label="Cari menu"><x-icon name="search" /></button>
                </header>
            @endunless

            <main class="erp-main flex-1">
                @if ($dashboardSummary)
                    @include('modules.core-system.dashboard.mobile', ['summary' => $dashboardSummary])
                    @include('modules.core-system.dashboard.desktop', ['summary' => $dashboardSummary])
                @else
                    <div class="erp-module p-4 sm:p-6">
                        <div class="mx-auto max-w-7xl space-y-6">
                            {{ $slot }}
                        </div>
                    </div>
                @endif
            </main>
        </div>
    </div>

    @include('components.layouts.mobile-navigation')
    @livewireScripts
</body>
</html>
