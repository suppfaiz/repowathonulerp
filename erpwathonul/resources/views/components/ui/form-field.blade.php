@props([
    'label',
    'name',
    'required' => false,
    'hint' => null,
])

<div class="space-y-1.5">
    <label for="{{ $name }}" class="block text-sm font-medium text-[#111827]">
        {{ $label }}
        @if ($required)
            <span class="text-[#DC2626]">*</span>
        @endif
    </label>

    {{ $slot }}

    @if ($hint)
        <p class="text-xs text-[#64748B]">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="text-xs font-medium text-[#DC2626]">{{ $message }}</p>
    @enderror
</div>
