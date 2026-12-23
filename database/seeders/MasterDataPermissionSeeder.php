<?php

namespace Database\Seeders;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeds Phase 2 Master Data permissions across the 11 institutional roles without disturbing Phase 1 customizations.
 */
class MasterDataPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'education-units.view', 'module' => 'master-data', 'name' => 'Lihat Unit Pendidikan', 'description' => 'Melihat daftar unit pendidikan formal, diniyah, dan tahfidz.'],
            ['slug' => 'education-units.manage', 'module' => 'master-data', 'name' => 'Kelola Unit Pendidikan', 'description' => 'Menambah dan memperbarui unit pendidikan.'],
            ['slug' => 'students.view', 'module' => 'students', 'name' => 'Lihat Data Santri', 'description' => 'Melihat direktori dan profil santri sesuai cakupan peran.'],
            ['slug' => 'students.create', 'module' => 'students', 'name' => 'Tambah Data Santri', 'description' => 'Mendaftarkan data induk santri baru.'],
            ['slug' => 'students.update', 'module' => 'students', 'name' => 'Ubah Data Santri', 'description' => 'Memperbarui biodata, status, dan penempatan santri.'],
            ['slug' => 'students.archive', 'module' => 'students', 'name' => 'Arsip & Pulihkan Santri', 'description' => 'Mengarsipkan atau memulihkan arsip data santri.'],
            ['slug' => 'students.import', 'module' => 'students', 'name' => 'Impor Massal Santri', 'description' => 'Mengimpor data santri secara massal dari CSV/Excel.'],
            ['slug' => 'students.export', 'module' => 'students', 'name' => 'Ekspor Data & Biodata Santri', 'description' => 'Mengekspor daftar santri ke CSV/Excel/PDF serta mencetak Biodata Santri PDF.'],
            ['slug' => 'guardians.view', 'module' => 'guardians', 'name' => 'Lihat Data Wali Santri', 'description' => 'Melihat direktori dan detail orang tua/wali santri.'],
            ['slug' => 'guardians.manage', 'module' => 'guardians', 'name' => 'Kelola Wali Santri', 'description' => 'Menambah, mengubah, dan menautkan wali ke satu atau beberapa santri.'],
            ['slug' => 'documents.view', 'module' => 'documents', 'name' => 'Lihat & Unduh Dokumen Privat', 'description' => 'Mengakses pratinjau/unduhan foto dan dokumen administrasi privat sesuai izin.'],
            ['slug' => 'documents.manage', 'module' => 'documents', 'name' => 'Kelola Dokumen Administrasi', 'description' => 'Mengunggah dan menghapus dokumen administrasi privat santri dan SDM.'],
            ['slug' => 'staff.view', 'module' => 'staff', 'name' => 'Lihat Data Guru & Pegawai', 'description' => 'Melihat direktori dan profil guru/ustaz serta tenaga kependidikan.'],
            ['slug' => 'staff.manage', 'module' => 'staff', 'name' => 'Kelola Guru & Pegawai', 'description' => 'Menambah, mengubah, menonaktifkan, dan menautkan akun SDM pondok.'],
            ['slug' => 'staff.export', 'module' => 'staff', 'name' => 'Ekspor Data Guru & Pegawai', 'description' => 'Mengekspor direktori guru dan pegawai ke CSV/Excel/PDF.'],
        ];

        $permissionMap = [];
        foreach ($permissions as $data) {
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
            $permissionMap[$permission->slug] = $permission->id;
        }

        $allSlugs = array_keys($permissionMap);

        $rolePermissions = [
            'super-administrator' => $allSlugs,
            'administrator-pondok' => $allSlugs,
            'pengasuh' => [
                'education-units.view',
                'students.view',
                'students.export',
                'guardians.view',
                'documents.view',
                'staff.view',
                'staff.export',
            ],
            'kepala-sekolah' => [
                'education-units.view',
                'students.view',
                'students.export',
                'guardians.view',
                'documents.view',
                'staff.view',
                'staff.export',
            ],
            'admin-akademik' => [
                'education-units.view',
                'education-units.manage',
                'students.view',
                'students.create',
                'students.update',
                'students.archive',
                'students.import',
                'students.export',
                'guardians.view',
                'guardians.manage',
                'documents.view',
                'documents.manage',
                'staff.view',
            ],
            'guru-ustaz' => [
                'education-units.view',
                'students.view',
                'staff.view',
            ],
            'wali-kelas' => [
                'education-units.view',
                'students.view',
                'guardians.view',
                'documents.view',
            ],
            'bendahara' => [
                'students.view',
                'guardians.view',
            ],
            'pengurus-asrama' => [
                'education-units.view',
                'students.view',
                'guardians.view',
            ],
            'santri' => [
                'portal.students.view',
                'portal.documents.view',
            ],
            'wali-santri' => [
                'portal.students.view',
                'portal.documents.view',
            ],
        ];

        $permissionMap += Permission::where('module', 'portal')->pluck('id', 'slug')->all();
        $now = now();
        foreach ($rolePermissions as $roleSlug => $slugs) {
            $role = Role::query()->where('slug', $roleSlug)->first();
            if (! $role) {
                continue;
            }

            $syncPayload = [];
            foreach ($slugs as $slug) {
                if (isset($permissionMap[$slug])) {
                    $syncPayload[$permissionMap[$slug]] = ['created_at' => $now];
                }
            }
            $role->permissions()->syncWithoutDetaching($syncPayload);
        }
    }
}
