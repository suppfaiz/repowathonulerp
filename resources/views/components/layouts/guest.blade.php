@props([
    'title' => 'Masuk Sistem',
    'heading',
    'description',
])

@php
    $settings = app(\App\Modules\SystemSettingsAudit\Services\SettingService::class)->all();
    $pondokName = $settings['pondok.name'] ?? config('app.name', 'Pondok Pesantren');
    $pondokMotto = $settings['pondok.motto'] ?? '';
    $emblem = asset('images/pesantren/emblem.svg');
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#122b4b">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $pondokName }}</title>
    <link rel="icon" href="{{ !empty($settings['branding.favicon_path']) ? route('branding.asset', 'favicon') : $emblem }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="guest-page antialiased">
    <x-ui.toast-container />

    <main class="guest-card">
        <header class="guest-brand">
            <img src="{{ !empty($settings['branding.logo_path']) ? route('branding.asset', 'logo') : $emblem }}" alt="" width="64" height="68">
            <h1>{{ $pondokName }}</h1>
            @if ($pondokMotto)
                <p>{{ $pondokMotto }}</p>
            @endif
        </header>
        <section class="guest-panel" aria-labelledby="form-heading">
            <h2 id="form-heading">{{ $heading }}</h2>
            <p>{{ $description }}</p>
            {{ $slot }}
        </section>
    </main>

    <footer>
        <span>&copy; {{ date('Y') }} {{ $pondokName }}</span>
        <span>Seluruh aktivitas diawasi demi keamanan data.</span>
    </footer>
    @livewireScripts
</body>
</html>
