<?php

namespace Database\Seeders;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeds Phase 4 Report Card (Rapor Online) permissions across all 11 institutional roles.
 */
class ReportCardPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'grading-schemes.view', 'module' => 'report-cards', 'name' => 'Lihat Skema Penilaian & Predikat', 'description' => 'Melihat konfigurasi komponen penilaian, bobot, dan skala predikat unit pendidikan.'],
            ['slug' => 'grading-schemes.manage', 'module' => 'report-cards', 'name' => 'Kelola Skema Penilaian & Predikat', 'description' => 'Membuat, memperbarui, dan mengaktifkan skema komponen bobot 100% serta skala predikat.'],
            ['slug' => 'scores.view', 'module' => 'report-cards', 'name' => 'Lihat Lembar Nilai Mata Pelajaran', 'description' => 'Melihat rekap nilai komponen mata pelajaran sesuai cakupan penugasan.'],
            ['slug' => 'scores.enter', 'module' => 'report-cards', 'name' => 'Input & Ajukan Nilai Guru', 'description' => 'Mengisi dan mengajukan nilai komponen mata pelajaran pada kelas dan mapel yang diampu.'],
            ['slug' => 'report-cards.view', 'module' => 'report-cards', 'name' => 'Lihat Rapor Santri', 'description' => 'Melihat direktori dan detail rapor santri sesuai cakupan peran.'],
            ['slug' => 'report-cards.verify', 'module' => 'report-cards', 'name' => 'Verifikasi Wali Kelas', 'description' => 'Mengisi rekap absensi/sikap/catatan wali kelas dan memverifikasi draf rapor.'],
            ['slug' => 'report-cards.approve', 'module' => 'report-cards', 'name' => 'Persetujuan Pimpinan Rapor', 'description' => 'Menyetujui rapor terverifikasi atau mengembalikan ke draf.'],
            ['slug' => 'report-cards.finalize', 'module' => 'report-cards', 'name' => 'Finalisasi & Penguncian Rapor', 'description' => 'Mengunci rapor secara permanen dan menerbitkan token QR verifikasi resmi.'],
            ['slug' => 'report-cards.publish', 'module' => 'report-cards', 'name' => 'Publikasi Rapor ke Portal', 'description' => 'Menerbitkan rapor final agar dapat diakses oleh Santri dan Wali Santri.'],
            ['slug' => 'report-cards.revise', 'module' => 'report-cards', 'name' => 'Revisi Pasca-Finalisasi Rapor', 'description' => 'Melakukan koreksi nilai teraudit setelah rapor difinalisasi atau dipublikasikan.'],
            ['slug' => 'report-cards.export', 'module' => 'report-cards', 'name' => 'Cetak PDF & Ekspor Massal Rapor', 'description' => 'Mengunduh PDF rapor satuan maupun paket arsip cetak massal per rombel.'],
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
                'grading-schemes.view',
                'scores.view',
                'report-cards.view',
                'report-cards.approve',
                'report-cards.finalize',
                'report-cards.publish',
                'report-cards.revise',
                'report-cards.export',
            ],
            'kepala-sekolah' => [
                'grading-schemes.view',
                'scores.view',
                'report-cards.view',
                'report-cards.approve',
                'report-cards.finalize',
                'report-cards.publish',
                'report-cards.revise',
                'report-cards.export',
            ],
            'guru-ustaz' => [
                'grading-schemes.view',
                'scores.view',
                'scores.enter',
            ],
            'wali-kelas' => [
                'grading-schemes.view',
                'scores.view',
                'scores.enter',
                'report-cards.view',
                'report-cards.verify',
                'report-cards.export',
            ],
            'santri' => [
                'portal.report-cards.view',
                'portal.report-cards.export',
            ],
            'wali-santri' => [
                'portal.report-cards.view',
                'portal.report-cards.export',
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
