@props([
    'name',
    'title' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
>
    <div x-show="open" x-transition.opacity class="fixed inset-0 bg-[#111827]/50" @click="open = false"></div>

    <div
        x-show="open"
        x-transition
        class="relative z-10 w-full {{ $maxWidth }} rounded-xl border border-[#E2E8F0] bg-[#FFFFFF] shadow-lg"
    >
        <div class="flex items-center justify-between border-b border-[#E2E8F0] px-5 py-4">
            <h3 class="text-base font-semibold text-[#111827]">{{ $title }}</h3>
            <button type="button" @click="open = false" class="rounded-lg p-1 text-[#64748B] hover:bg-[#F8FAFC] hover:text-[#111827]">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>

        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>
