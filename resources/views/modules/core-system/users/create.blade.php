<x-layouts.app title="Tambah Pengguna" :breadcrumbs="[['label' => 'Manajemen Pengguna', 'url' => route('system.users.index')], ['label' => 'Tambah Pengguna']]">
    @include('modules.core-system.users.partials.form', ['targetUser' => null, 'assignedRoleIds' => []])
</x-layouts.app>
