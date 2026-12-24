@if ($summary['pendingChats'] ?? 0)
    <a wire:navigate href="{{ route('cms.admin.chat.index') }}" class="wc-notice">
        <x-icon name="message-circle" />
        <span>{{ $summary['pendingChats'] }} chat belum dibalas</span>
        <x-icon name="chevron-right" class="ml-auto size-4" />
    </a>
@endif
