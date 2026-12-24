@props([
    'variant' => 'neutral',
])

@php
    $classes = match ($variant) {
        'success' => 'bg-[#DCFCE7] text-[#16A34A] border-[#BBF7D0]',
        'warning' => 'bg-[#FEF3C7] text-[#B45309] border-[#FDE68A]',
        'danger' => 'bg-[#FEE2E2] text-[#DC2626] border-[#FECACA]',
        'primary' => 'bg-pondok-100 text-pondok-900 border-[#CBD5E1]',
        default => 'bg-[#F8FAFC] text-[#64748B] border-[#E2E8F0]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium {$classes}"]) }}>
    {{ $slot }}
</span>
