@php
    $groupIcons = [
        'Master Data' => 'database',
        'Akademik' => 'graduation-cap',
        'Rapor Online' => 'clipboard-check',
        'Website CMS' => 'globe',
        'PPDB Online' => 'user-plus',
        'Keuangan Pondok' => 'wallet',
        'Asrama & Kesantrian' => 'building-2',
        'Laporan & Portal' => 'bar-chart-3',
        'Sistem & Keamanan' => 'shield-check',
    ];
@endphp

<aside class="desk-sidebar sticky top-0 hidden shrink-0 flex-col text-white lg:flex"
    x-data="{ query: '', get term() { return this.query.trim().toLowerCase() }, matches(text) { return text.toLowerCase().includes(this.term) } }"
    @keydown.window="if ($event.key === '/' && !$event.metaKey && !$event.ctrlKey && !$event.altKey && $el.offsetWidth && !$event.target.closest('input, textarea, select, [contenteditable]')) { $event.preventDefault(); $refs.search.focus() }">
    <a wire:navigate href="{{ route('dashboard') }}" class="desk-brand">
        <img src="{{ $hasLogo ? route('branding.asset', 'logo') : asset('images/pesantren/emblem.svg') }}" alt="" width="40" height="40">
        <div class="min-w-0">
            <strong class="block truncate">{{ $pondokShort }}</strong>
            <span>ERP Pondok Pesantren</span>
        </div>
    </a>
    <label class="desk-search">
        <x-icon name="search" class="size-4 shrink-0" />
        <input type="search" x-ref="search" x-model="query" @keydown.escape="query = ''" placeholder="Cari menu..." aria-label="Cari menu navigasi" aria-keyshortcuts="/">
        <kbd x-show="!query">/</kbd>
    </label>
    <nav aria-label="Menu utama" class="desk-menu">
        @foreach ($navigation as $section)
            @php
                $main = $section['group'] === 'Utama';
                $activeGroup = collect($section['items'])->contains(fn ($item) => request()->routeIs(...explode('|', $item['active'])));
                $expanded = $main || $activeGroup;
                $labels = collect($section['items'])->map(fn ($item) => $item['label'].' '.$section['group']);
            @endphp
            <div class="desk-group" x-data="{ open: @js($expanded) }" :hidden="!@js($labels).some(label => matches(label))">
                @unless ($main)
                    <button type="button" class="desk-link" @click="open = !open" :aria-expanded="open || !!term" :disabled="!!term">
                        <x-icon :name="$groupIcons[$section['group']] ?? 'layers'" />
                        {{ $section['group'] }}
                        <x-icon name="chevron-right" class="desk-chevron" x-bind:class="(open || term) && 'rotate-90'" />
                    </button>
                @endunless
                <ul @class(['desk-submenu' => !$main]) x-show="open || term" x-transition.opacity.duration.150ms @unless ($expanded) x-cloak @endunless>
                    @foreach ($section['items'] as $item)
                        <li x-show="matches(@js($item['label'].' '.$section['group']))">
                            <a wire:navigate href="{{ route($item['route']) }}" class="desk-link"
                                @if (request()->routeIs(...explode('|', $item['active']))) aria-current="page" @endif>
                                <x-icon :name="$item['icon']" />
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <p role="status" class="desk-no-results">Menu tidak ditemukan.</p>
    </nav>
</aside>
