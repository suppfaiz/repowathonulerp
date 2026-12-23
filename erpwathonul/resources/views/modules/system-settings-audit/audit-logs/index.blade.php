<x-layouts.app title="Audit Log" :breadcrumbs="[['label' => 'Sistem'], ['label' => 'Audit Log']]">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#111827]">Audit Log Aktivitas</h1>
            <p class="text-sm text-[#64748B]">Catatan perubahan data sensitif dan aktivitas autentikasi yang bersifat permanen (hanya baca).</p>
        </div>

        <x-ui.badge variant="primary">Immutable Ledger</x-ui.badge>
    </div>

    <livewire:system-settings-audit.audit-log-viewer />
</x-layouts.app>
