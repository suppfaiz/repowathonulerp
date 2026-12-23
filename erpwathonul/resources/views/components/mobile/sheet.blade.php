@props(['id', 'title'])
<dialog id="{{ $id }}" class="phone-sheet lg:hidden" aria-labelledby="{{ $id }}-title">
    <div class="sheet-frame">
        <div class="sheet-head">
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <button type="button" data-dismiss aria-label="Tutup {{ $title }}"><x-icon name="x" /></button>
        </div>
        {{ $slot }}
    </div>
</dialog>
