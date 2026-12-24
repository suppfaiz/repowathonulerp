<?php

namespace Database\Seeders;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\Inventaris\Services\AssetSetup;
use Illuminate\Database\Seeder;

/**
 * Seeds the 11 core pesantren roles and Phase 1 module permissions.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'dashboard.view', 'module' => 'dashboard', 'name' => 'Lihat Dashboard', 'description' => 'Mengakses halaman dashboard utama sesuai peran.'],
            ['slug' => 'users.view', 'module' => 'users', 'name' => 'Lihat Daftar Pengguna', 'description' => 'Melihat daftar dan detail akun pengguna.'],
            ['slug' => 'users.create', 'module' => 'users', 'name' => 'Tambah Pengguna', 'description' => 'Membuat akun pengguna baru.'],
            ['slug' => 'users.update', 'module' => 'users', 'name' => 'Ubah Pengguna', 'description' => 'Mengubah profil, peran, dan reset kata sandi pengguna.'],
            ['slug' => 'users.deactivate', 'module' => 'users', 'name' => 'Nonaktifkan Pengguna', 'description' => 'Mengaktifkan atau menonaktifkan akun pengguna.'],
            ['slug' => 'roles.view', 'module' => 'rbac', 'name' => 'Lihat Peran & Hak Akses', 'description' => 'Melihat daftar peran dan matriks izin akses.'],
            ['slug' => 'roles.manage', 'module' => 'rbac', 'name' => 'Kelola Hak Akses Peran', 'description' => 'Mengubah pemetaan izin akses pada peran sistem.'],
            ['slug' => 'settings.view', 'module' => 'settings', 'name' => 'Lihat Pengaturan Pondok', 'description' => 'Melihat konfigurasi identitas, keamanan, dan cadangan pondok.'],
            ['slug' => 'settings.update', 'module' => 'settings', 'name' => 'Ubah Pengaturan Pondok', 'description' => 'Memperbarui konfigurasi pondok, logo, kebijakan MFA, dan jadwal backup.'],
            ['slug' => 'audit-logs.view', 'module' => 'audit', 'name' => 'Lihat Log Audit Keamanan', 'description' => 'Menelusuri catatan audit autentikasi dan perubahan data sensitif.'],
            ['slug' => 'backups.view', 'module' => 'backups', 'name' => 'Lihat Status Backup', 'description' => 'Melihat riwayat pencadangan database dan panduan pemulihan.'],
            ['slug' => 'backups.run', 'module' => 'backups', 'name' => 'Jalankan Backup Manual', 'description' => 'Memicu proses pencadangan database dan penyimpanan privat secara manual.'],
            ['slug' => 'backups.download', 'module' => 'backups', 'name' => 'Unduh Arsip Backup', 'description' => 'Mengunduh berkas arsip cadangan dari penyimpanan privat.'],
        ];

        $permissionMap = [];
        foreach ($permissions as $data) {
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
            $permissionMap[$permission->slug] = $permission->id;
        }

        $roles = [
            [
                'slug' => 'super-administrator',
                'name' => 'Super Administrator',
                'description' => 'Otoritas penuh pengelolaan sistem, keamanan, peran, dan cadangan data.',
                'is_system' => true,
                'is_super_admin' => true,
                'sort_order' => 1,
                'permissions' => array_keys($permissionMap),
            ],
            [
                'slug' => 'administrator-pondok',
                'name' => 'Administrator Pondok',
                'description' => 'Pengelola operasional pondok, akun pengguna, dan pengaturan kelembagaan.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 2,
                'permissions' => [
                    'dashboard.view',
                    'users.view',
                    'users.create',
                    'users.update',
                    'users.deactivate',
                    'roles.view',
                    'settings.view',
                    'settings.update',
                    'audit-logs.view',
                    'backups.view',
                ],
            ],
            [
                'slug' => 'pengasuh',
                'name' => 'Pengasuh / Pimpinan Pondok',
                'description' => 'Pimpinan pondok pesantren dengan akses pengawasan menyeluruh dan audit.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 3,
                'permissions' => [
                    'dashboard.view',
                    'users.view',
                    'roles.view',
                    'settings.view',
                    'audit-logs.view',
                    'backups.view',
                ],
            ],
            [
                'slug' => 'kepala-sekolah',
                'name' => 'Kepala Sekolah / Madrasah',
                'description' => 'Pimpinan satuan pendidikan formal/diniyah dan persetujuan rapor.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 4,
                'permissions' => ['dashboard.view', 'users.view'],
            ],
            [
                'slug' => 'admin-akademik',
                'name' => 'Admin Akademik',
                'description' => 'Pengelola data akademik, kurikulum, kelas, dan jadwal pelajaran.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 5,
                'permissions' => ['dashboard.view', 'users.view'],
            ],
            [
                'slug' => 'guru-ustaz',
                'name' => 'Guru / Ustaz',
                'description' => 'Tenaga pendidik mata pelajaran formal, diniyah, dan pembimbing tahfidz.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 6,
                'permissions' => ['dashboard.view'],
            ],
            [
                'slug' => 'wali-kelas',
                'name' => 'Wali Kelas',
                'description' => 'Penanggung jawab rombongan belajar dan verifikator nilai rapor.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 7,
                'permissions' => ['dashboard.view'],
            ],
            [
                'slug' => 'bendahara',
                'name' => 'Bendahara',
                'description' => 'Pengelola tagihan, pencatatan pembayaran, dan laporan keuangan pondok.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 8,
                'permissions' => ['dashboard.view'],
            ],
            [
                'slug' => 'pengurus-asrama',
                'name' => 'Pengurus Asrama',
                'description' => 'Pengelola kamar asrama, penempatan santri, perizinan, dan absensi pondok.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 9,
                'permissions' => ['dashboard.view'],
            ],
            [
                'slug' => 'santri',
                'name' => 'Santri',
                'description' => 'Akses portal santri untuk jadwal, kehadiran, dan informasi pribadi.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 10,
                'permissions' => ['dashboard.view'],
            ],
            [
                'slug' => 'wali-santri',
                'name' => 'Wali Santri',
                'description' => 'Akses portal wali untuk memantau perkembangan anak yang terhubung.',
                'is_system' => true,
                'is_super_admin' => false,
                'sort_order' => 11,
                'permissions' => ['dashboard.view'],
            ],
        ];

        $now = now();
        foreach ($roles as $roleData) {
            $permissionSlugs = $roleData['permissions'];
            unset($roleData['permissions']);

            $role = Role::query()->updateOrCreate(
                ['slug' => $roleData['slug']],
                $roleData
            );

            $syncPayload = [];
            foreach ($permissionSlugs as $slug) {
                if (isset($permissionMap[$slug])) {
                    $syncPayload[$permissionMap[$slug]] = ['created_at' => $now];
                }
            }
            $role->permissions()->syncWithoutDetaching($syncPayload);
        }

        AssetSetup::installPermissions();
    }
}
