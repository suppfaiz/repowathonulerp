@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variantClass = match ($variant) {
        'secondary' => 'bg-[#FFFFFF] text-[#111827] border border-[#E2E8F0] hover:bg-[#F8FAFC] focus:ring-pondok-900',
        'danger' => 'bg-[#DC2626] text-[#FFFFFF] border border-[#DC2626] hover:bg-[#B91C1C] focus:ring-[#DC2626]',
        'ghost' => 'bg-transparent text-[#64748B] border border-transparent hover:bg-[#F8FAFC] hover:text-[#111827] focus:ring-pondok-900',
        default => 'bg-pondok-900 text-[#FFFFFF] border border-pondok-900 hover:bg-pondok-950 focus:ring-pondok-900',
    };

    $sizeClass = match ($size) {
        'sm' => 'px-3 py-1.5 text-xs',
        'lg' => 'px-5 py-2.5 text-sm',
        default => 'px-4 py-2 text-sm',
    };
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 rounded-lg font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed {$variantClass} {$sizeClass}"]) }}
>
    {{ $slot }}
</button>
