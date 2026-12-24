<x-layouts.app title="Aset Pondok" :breadcrumbs="[['label' => 'Master Data'], ['label' => 'Aset Pondok']]">
    <section class="inv inv-panel mx-auto mt-8 max-w-lg p-7 text-center">
        <x-icon name="package" class="mx-auto mb-4 size-14 rounded-2xl bg-emerald-50 p-3 text-emerald-700" />
        <h1>Aset Pondok</h1>
        @if (auth()->user()->isSuperAdmin())
            <p class="my-4 text-slate-600">Aktifkan inventaris untuk mencatat barang, lokasi, kondisi, dan nilai perolehan. ERP akan menyiapkan tabel aset dan hak akses awal.</p>
            <form method="POST" action="{{ route('assets.activate') }}">
                @csrf
                <button class="inv-btn primary">Aktifkan Inventaris</button>
            </form>
        @else
            <p class="mt-3">Hubungi Super Administrator untuk mengaktifkan inventaris.</p>
        @endif
    </section>
</x-layouts.app>
