@if (!empty($summary['securityAlerts']))
    <a wire:navigate href="{{ route('system.backups.index') }}#perlindungan" class="wc-notice" style="background:#fffbeb;color:#92400e;border-color:#fde68a">
        <x-icon name="shield-alert" />
        <span>Keamanan 24 jam terakhir · {{ implode(' · ', $summary['securityAlerts']) }}</span>
        <x-icon name="chevron-right" class="ml-auto size-4" />
    </a>
@endif
