<?php

namespace Database\Seeders;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeds Phase 3 Academic Management permissions across the 11 institutional roles.
 */
class AcademicPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'academic-years.view', 'module' => 'academic', 'name' => 'Lihat Tahun Ajaran & Semester', 'description' => 'Melihat kalender tahun ajaran dan semester pondok.'],
            ['slug' => 'academic-years.manage', 'module' => 'academic', 'name' => 'Kelola Tahun Ajaran & Semester', 'description' => 'Membuat, mengubah, menghapus, dan mengaktifkan tahun ajaran serta semester.'],
            ['slug' => 'curricula.view', 'module' => 'academic', 'name' => 'Lihat Kurikulum & Mata Pelajaran', 'description' => 'Melihat struktur kurikulum dan daftar mata pelajaran formal/diniyah.'],
            ['slug' => 'curricula.manage', 'module' => 'academic', 'name' => 'Kelola Kurikulum', 'description' => 'Menambah dan memperbarui master kurikulum unit pendidikan.'],
            ['slug' => 'subjects.manage', 'module' => 'academic', 'name' => 'Kelola Mata Pelajaran', 'description' => 'Menambah, mengubah, dan menonaktifkan mata pelajaran dalam kurikulum.'],
            ['slug' => 'classrooms.view', 'module' => 'academic', 'name' => 'Lihat Kelas & Rombel', 'description' => 'Melihat direktori kelas, wali kelas, dan daftar penempatan santri.'],
            ['slug' => 'classrooms.manage', 'module' => 'academic', 'name' => 'Kelola Kelas & Wali Kelas', 'description' => 'Membuat, memperbarui, dan menetapkan wali kelas rombongan belajar.'],
            ['slug' => 'teaching-assignments.manage', 'module' => 'academic', 'name' => 'Kelola Penugasan Guru Mengajar', 'description' => 'Menetapkan guru pengampu mata pelajaran per kelas dan semester.'],
            ['slug' => 'schedules.view', 'module' => 'academic', 'name' => 'Lihat Jadwal Pelajaran', 'description' => 'Melihat jadwal pelajaran kelas, guru, atau santri.'],
            ['slug' => 'schedules.manage', 'module' => 'academic', 'name' => 'Kelola Jadwal Pelajaran', 'description' => 'Menambah, memperbarui, dan menghapus slot jadwal pelajaran dengan deteksi bentrok.'],
            ['slug' => 'schedules.export', 'module' => 'academic', 'name' => 'Ekspor PDF Jadwal Pelajaran', 'description' => 'Mengunduh jadwal pelajaran mingguan dalam format PDF.'],
            ['slug' => 'enrollments.view', 'module' => 'academic', 'name' => 'Lihat Penempatan Kelas Santri', 'description' => 'Melihat anggota rombel dan riwayat penempatan kelas santri.'],
            ['slug' => 'enrollments.manage', 'module' => 'academic', 'name' => 'Kelola Penempatan & Pindah Kelas', 'description' => 'Menempatkan santri ke kelas dan memproses perpindahan kelas pada tahun ajaran berjalan.'],
            ['slug' => 'progression.manage', 'module' => 'academic', 'name' => 'Kelola Kenaikan Kelas & Kelulusan', 'description' => 'Menjalankan kenaikan kelas, tinggal kelas, dan kelulusan massal teraudit.'],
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
            'admin-akademik' => $allSlugs,
            'pengasuh' => [
                'academic-years.view',
                'curricula.view',
                'classrooms.view',
                'schedules.view',
                'schedules.export',
                'enrollments.view',
            ],
            'kepala-sekolah' => [
                'academic-years.view',
                'curricula.view',
                'classrooms.view',
                'schedules.view',
                'schedules.export',
                'enrollments.view',
            ],
            'guru-ustaz' => [
                'academic-years.view',
                'curricula.view',
                'classrooms.view',
                'schedules.view',
                'schedules.export',
            ],
            'wali-kelas' => [
                'academic-years.view',
                'curricula.view',
                'classrooms.view',
                'schedules.view',
                'schedules.export',
                'enrollments.view',
            ],
            'bendahara' => [
                'academic-years.view',
                'classrooms.view',
                'enrollments.view',
            ],
            'pengurus-asrama' => [
                'academic-years.view',
                'classrooms.view',
                'schedules.view',
                'enrollments.view',
            ],
            'santri' => [
                'portal.schedules.view',
                'portal.schedules.export',
                'portal.enrollments.view',
            ],
            'wali-santri' => [
                'portal.schedules.view',
                'portal.schedules.export',
                'portal.enrollments.view',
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
