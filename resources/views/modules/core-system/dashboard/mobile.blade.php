@php
    $highlights = collect($summary['cards'])->sortBy(fn ($card) => $card['mobileRank'] ?? 99)->take(3)->values();
    $items = $mobile['items'];
    $canAudit = $user->can('audit-logs.view');
@endphp

<div class="phone-dashboard lg:hidden">
    <div class="phone-sky">
        <div class="phone-width">
            <div class="phone-top">
                <div class="phone-brand">
                    <img src="{{ $logoUrl }}" alt="" width="44" height="44"
                        @if (empty($settings['branding.logo_path'])) style="background: transparent; padding: 0; border-radius: 0; width: 44px; height: 44px" @endif>
                    <div class="min-w-0">
                        <strong class="truncate">{{ $pondokShort }}</strong>
                        <p>{{ now($timezone)->locale('id')->translatedFormat('l, j F Y') }}</p>
                    </div>
                </div>
                <button type="button" aria-label="Cari menu" data-open="app-menu" data-search><x-icon name="search" /></button>
                <button type="button" aria-label="Buka akun saya" data-open="app-account"><span class="phone-avatar">{{ $initials }}</span></button>
            </div>
            <div class="phone-welcome">
                <p>Assalamu’alaikum,</p>
                <h1>{{ $user->name }}</h1>
                @if ($user->name === $primaryRoleName)
                    <span><x-icon name="user" class="size-4" /> {{ '@'.$user->username }}</span>
                @else
                    <span><x-icon name="shield-check" class="size-4" /> {{ $primaryRoleName }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="phone-width phone-content">
        @include('modules.core-system.dashboard.security-notice')
        @include('modules.website-cms.chat.notice')
        <section class="phone-card phone-overview">
            <div class="phone-section-heading">
                <h2>Ringkasan</h2>
                <button type="button" data-open="app-summary">Lihat semua <x-icon name="chevron-right" /></button>
            </div>
            <div class="phone-stats">
                @foreach ($highlights as $card)
                    <button type="button" data-open="app-summary" data-metric="{{ $card['label'] }}">
                        <span class="stat-line" data-color="{{ ['blue', 'green', 'orange'][$loop->index] }}">
                            <x-icon :name="$card['icon']" />
                            <strong @class(['text-metric' => ! is_numeric($card['value'])])>{{ $card['value'] }}</strong>
                        </span>
                        <span>{{ $card['label'] === 'Kelas / Rombel Aktif' ? 'Kelas Aktif' : $card['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </section>

        @if ($items)
            <section>
                <div class="phone-section-heading">
                    <h2>Akses cepat</h2>
                    <button type="button" data-open="app-edit"><x-icon name="pencil" /> Atur</button>
                </div>
                <div class="phone-shortcuts" data-preference="pondok.shortcuts.{{ $user->public_id }}">
                    @foreach ($items as $route => $item)
                        <a wire:navigate href="{{ route($route) }}" data-route="{{ $route }}" @if($loop->index >= 8) hidden @endif>
                            <span data-color="{{ $item['color'] }}"><x-icon :name="$item['icon']" /></span>
                            {{ $item['short'] }}
                        </a>
                    @endforeach
                </div>
                <p class="shortcut-feedback" role="status"></p>
            </section>
        @endif

        <section class="phone-feed">
            <div class="phone-section-heading">
                <h2>{{ $canAudit ? 'Aktivitas terbaru' : 'Pengumuman' }}</h2>
                <a @if($canAudit) wire:navigate @endif href="{{ route($canAudit ? 'system.audit-logs.index' : 'cms.public.announcements') }}" @unless($canAudit) data-leave-erp @endunless>
                    Lihat semua <x-icon name="chevron-right" />
                </a>
            </div>
            <div class="phone-card">
                @if ($canAudit)
                    @forelse ($summary['recentAudits'] as $log)
                        @php
                            [$icon, $color, $event] = match ($log->event) {
                                'auth.login' => ['log-in', 'green', 'Berhasil masuk'],
                                'auth.logout' => ['log-out', 'blue', 'Keluar dari sistem'],
                                'auth.login_failed' => ['shield-alert', 'orange', 'Gagal masuk'],
                                default => ['file-text', 'violet', $log->description ?: $log->event],
                            };
                        @endphp
                        <details class="activity-row">
                            <summary>
                                <span class="feed-icon" data-color="{{ $color }}"><x-icon :name="$icon" /></span>
                                <span class="feed-info">
                                    <strong class="line-clamp-2">{{ $event }}</strong>
                                    <span class="truncate">{{ $log->actor_name ?: 'Sistem' }}</span>
                                </span>
                                <time datetime="{{ $log->created_at?->toAtomString() }}">{{ $log->created_at?->gt(now()->subMinute()) ? 'Baru saja' : $log->created_at?->locale('id')->diffForHumans() }}</time>
                            </summary>
                            <div class="feed-detail">
                                <p>{{ $log->description }}</p>
                                <p>{{ $log->event }} · {{ $log->created_at?->copy()->timezone($timezone)->locale('id')->translatedFormat('j M Y, H:i') }}</p>
                            </div>
                        </details>
                    @empty
                        <p class="feed-empty">Belum ada aktivitas tercatat.</p>
                    @endforelse
                @else
                    @forelse ($summary['announcements'] as $post)
                        <a class="announcement-row" data-leave-erp href="{{ route('cms.public.announcements') }}#info-{{ $post->public_id }}">
                            <span class="feed-icon" data-color="orange"><x-icon name="megaphone" /></span>
                            <span class="feed-info">
                                <strong>{{ $post->title }}</strong>
                                <span>{{ $post->published_at?->copy()->timezone($timezone)->locale('id')->translatedFormat('j F Y') }}</span>
                            </span>
                            <x-icon name="chevron-right" />
                        </a>
                    @empty
                        <p class="feed-empty">Belum ada pengumuman dari pondok.</p>
                    @endforelse
                @endif
            </div>
        </section>
    </div>
</div>

<x-mobile.sheet id="app-summary" title="Ringkasan lengkap">
    <div class="sheet-scroll">
        @foreach ($summary['cards'] as $card)
            <div class="metric-row" data-name="{{ $card['label'] }}">
                <span class="feed-icon" data-color="{{ ['success' => 'green', 'warning' => 'orange'][$card['tone']] ?? 'blue' }}"><x-icon :name="$card['icon']" /></span>
                <div class="feed-info">
                    <strong>{{ $card['label'] }}</strong>
                    <span>{{ $card['hint'] }}</span>
                </div>
                <strong>{{ $card['value'] }}</strong>
            </div>
        @endforeach
    </div>
</x-mobile.sheet>

@if ($items)
    <x-mobile.sheet id="app-edit" title="Atur akses cepat">
        <p class="edit-hint">Pilih hingga 8 menu sesuai urutan yang diinginkan. Ketuk lagi untuk menghapus pilihan.</p>
        <div class="sheet-scroll">
            @foreach ($items as $route => $item)
                <button type="button" class="menu-link" data-choice="{{ $route }}">
                    <x-icon :name="$item['icon']" /><span>{{ $item['label'] }}</span>
                    <span class="choice-number"></span>
                </button>
            @endforeach
        </div>
        <div class="edit-actions">
            <button type="button" data-reset>Kembali ke awal</button>
            <button type="button" data-save>Simpan</button>
        </div>
    </x-mobile.sheet>
@endif
