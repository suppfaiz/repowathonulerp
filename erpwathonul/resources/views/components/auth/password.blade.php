@props(['name' => 'password', 'label' => 'Kata sandi', 'autocomplete' => 'current-password'])

<x-ui.form-field :label="$label" :name="$name" required>
    <div class="guest-input" x-data="{ visible: false }">
        <x-icon name="lock" />
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="password"
            :type="visible ? 'text' : 'password'"
            autocomplete="{{ $autocomplete }}"
            placeholder="{{ $label }}"
            required
        >
        <button type="button" x-cloak @click="visible = !visible"
            aria-controls="{{ $name }}" :aria-label="(visible ? 'Sembunyikan ' : 'Tampilkan ') + @js(Str::lower($label))">
            <x-icon name="eye" x-show="!visible" />
            <x-icon name="eye-off" x-show="visible" />
        </button>
    </div>
</x-ui.form-field>
