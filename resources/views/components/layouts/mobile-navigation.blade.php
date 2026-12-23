@php
    $tabs = $mobile['tabs'];
    $inModule = ! request()->routeIs('dashboard', 'profile.*');
    $tabActive = collect($tabs)->contains(fn ($item) => request()->routeIs(...explode('|', $item['active'])));
@endphp

<nav class="phone-dock lg:hidden" aria-label="Navigasi bawah">
    <a wire:navigate href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
        <x-icon name="house" /> Beranda
    </a>
    @foreach (['left', 'right'] as $side)
        @if ($side === 'right')
            <button type="button" class="dock-menu" data-open="app-menu" aria-haspopup="dialog" @if ($inModule && ! $tabActive) aria-current="true" @endif>
                <span><x-icon name="grid-2x2" /></span> Menu
            </button>
        @endif
        @if (isset($tabs[$side]))
            @php $tab = $tabs[$side]; @endphp
            <a wire:navigate href="{{ route($tab['route']) }}" @if(request()->routeIs(...explode('|', $tab['active']))) aria-current="page" @endif>
                <x-icon :name="$tab['route'] === 'academic.schedules.index' ? 'calendar-days' : $tab['icon']" />
                {{ $tab['short'] }}
            </a>
        @endif
    @endforeach
    <button type="button" data-open="app-account" aria-haspopup="dialog" @if(request()->routeIs('profile.*')) aria-current="page" @endif>
        <x-icon name="user" /> Akun
    </button>
</nav>

<x-mobile.sheet id="app-menu" title="Semua menu">
    <label class="sheet-search">
        <x-icon name="search" />
        <input type="search" placeholder="Cari menu atau modul" aria-label="Cari menu atau modul" autocomplete="off">
    </label>
    <div class="sheet-scroll">
        @foreach ($navigation as $section)
            <section class="menu-section">
                <h3>{{ $section['group'] }}</h3>
                @foreach ($section['items'] as $link)
                    <a wire:navigate class="menu-link" href="{{ route($link['route']) }}" @if(request()->routeIs(...explode('|', $link['active']))) aria-current="page" @endif>
                        <x-icon :name="$link['icon']" />
                        <span>{{ $link['label'] }}</span>
                        <x-icon name="chevron-right" />
                    </a>
                @endforeach
            </section>
        @endforeach
        <div class="menu-empty" role="status" hidden>
            <p>Menu tidak ditemukan.</p>
            <button type="button" data-clear>Hapus pencarian</button>
        </div>
    </div>
</x-mobile.sheet>

<x-mobile.sheet id="app-account" title="Akun saya">
    <div class="sheet-scroll">
        <div class="account-identity">
            <span class="phone-avatar">{{ $initials }}</span>
            <div>
                <strong>{{ $user?->name }}</strong>
                <p>{{ $user?->email ?? $user?->username }}</p>
                <p>{{ $user?->roles->pluck('name')->join(', ') ?: $primaryRoleName }}</p>
            </div>
        </div>
        @foreach ([
            ['profile.edit', 'user', 'Profil saya'],
            ['profile.password.edit', 'lock', 'Ubah kata sandi'],
            ['profile.mfa.edit', 'shield-check', 'Keamanan MFA'],
            ['home', 'globe', 'Website pondok'],
        ] as [$destination, $icon, $label])
            <a @if ($destination === 'profile.edit') wire:navigate @endif href="{{ route($destination) }}" class="menu-link" @if ($destination === 'home') data-leave-erp @endif>
                <x-icon :name="$icon" /><span>{{ $label }}</span><x-icon name="chevron-right" />
            </a>
        @endforeach
        <form method="POST" action="{{ route('logout') }}" data-leave-erp>
            @csrf
            <button class="menu-link sign-out" type="submit"><x-icon name="log-out" /> Keluar</button>
        </form>
    </div>
</x-mobile.sheet>
