@props([
    'icon' => 'search',
    'title' => 'Tidak ada data',
    'description' => 'Belum ada data yang sesuai dengan kriteria pencarian atau filter saat ini.',
])

<div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-[#E2E8F0] bg-[#F8FAFC] px-6 py-12 text-center">
    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-[#FFFFFF] text-[#64748B] border border-[#E2E8F0]">
        <x-icon :name="$icon" class="h-6 w-6" />
    </div>
    <h3 class="text-sm font-semibold text-[#111827]">{{ $title }}</h3>
    <p class="mt-1 max-w-md text-xs text-[#64748B]">{{ $description }}</p>
    @if (trim($slot) !== '')
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
