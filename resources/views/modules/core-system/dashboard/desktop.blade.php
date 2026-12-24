@php
    $cards = collect($summary['cards']);
    // A metric may be visible even if its corresponding management screen is restricted.
    $routes = collect($navigation)->pluck('items')->collapse()->keyBy('route');
    $highlights = $cards->whereNull('section');
    if ($cards->count() <= 4 || $highlights->isEmpty()) {
        $highlights = $cards->take(4);
    }
    $highlights = $highlights->sortBy(fn ($card) => $card['mobileRank'] ?? 99);
    $groups = $cards->except($highlights->keys()->all())->groupBy('section');
    $sections = [
        'Akademik' => 'book-open',
        'Operasional' => 'layers',
        'Sistem' => 'shield-check',
    ];
    $canAudit = $user->can('audit-logs.view');
    $today = now($timezone)->locale('id');
@endphp

<div class="desk-dashboard hidden lg:block" x-data="{ details: false }" :class="{ 'show-details': details }">
    <div class="desk-welcome">
        <div>
            <h1>Assalamu’alaikum, {{ $user->name }}</h1>
            <time datetime="{{ $today->toDateString() }}">
                <x-icon name="calendar-days" class="size-4" /> {{ $today->translatedFormat('l, j F Y') }}
            </time>
        </div>
        <button type="button" @click="details = !details" :aria-pressed="details" class="desk-toggle">
            <x-icon name="eye" class="size-4" />
            <span x-text="details ? 'Sembunyikan detail' : 'Tampilkan detail'">Tampilkan detail</span>
        </button>
    </div>

    @include('modules.core-system.dashboard.security-notice')
    @include('modules.website-cms.chat.notice')
    <section class="desk-highlights" aria-label="Ringkasan" style="--columns: {{ $highlights->count() }}">
        @foreach ($highlights as $card)
            @include('modules.core-system.dashboard.metric', ['featured' => true])
        @endforeach
    </section>

    @if ($groups->isNotEmpty())
        <div class="desk-groups" style="--columns: {{ $groups->count() }}; --rows: {{ 1 + $groups->max(fn ($group) => $group->count()) }}">
            @foreach ($sections as $name => $icon)
                @if ($groups->has($name))
                    <section class="desk-panel">
                        <h2><x-icon :name="$icon" /> {{ $name }}</h2>
                        @foreach ($groups[$name] as $card)
                            @include('modules.core-system.dashboard.metric', ['featured' => false])
                        @endforeach
                    </section>
                @endif
            @endforeach
        </div>
    @endif

    <section class="desk-panel desk-feed">
        <div class="desk-feed-heading">
            <h2>
                <x-icon :name="$canAudit ? 'history' : 'megaphone'" />
                {{ $canAudit ? 'Aktivitas audit terbaru' : 'Pengumuman' }}
            </h2>
            <a @if($canAudit) wire:navigate @endif href="{{ route($canAudit ? 'system.audit-logs.index' : 'cms.public.announcements') }}">
                Lihat semua <x-icon name="arrow-right" class="size-4" />
            </a>
        </div>
        @if ($canAudit && $summary['recentAudits']->isNotEmpty())
            <table>
                <thead><tr><th>Waktu</th><th>Pengguna</th><th>Peristiwa</th><th>Deskripsi</th></tr></thead>
                <tbody>
                    @foreach ($summary['recentAudits'] as $log)
                        <tr>
                            <td><time datetime="{{ $log->created_at?->toAtomString() }}">{{ $log->created_at?->copy()->timezone($timezone)->locale('id')->translatedFormat('j M Y, H:i') }}</time></td>
                            <td>{{ $log->actor_name ?: 'Sistem' }}</td>
                            <td><span class="desk-event">{{ $log->event }}</span></td>
                            <td>{{ $log->description }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif (! $canAudit && $summary['announcements']->isNotEmpty())
            @foreach ($summary['announcements'] as $post)
                <a class="desk-post" href="{{ route('cms.public.announcements') }}#info-{{ $post->public_id }}">
                    {{ $post->title }}
                    @if ($post->published_at)
                        <time datetime="{{ $post->published_at->toAtomString() }}">{{ $post->published_at->copy()->timezone($timezone)->locale('id')->translatedFormat('j M Y') }}</time>
                    @endif
                    <x-icon name="chevron-right" class="size-4" />
                </a>
            @endforeach
        @else
            <p class="desk-empty">{{ $canAudit ? 'Belum ada aktivitas tercatat.' : 'Belum ada pengumuman.' }}</p>
        @endif
    </section>
</div>
