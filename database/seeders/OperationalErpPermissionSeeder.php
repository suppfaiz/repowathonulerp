<?php

namespace Database\Seeders;

use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use Illuminate\Database\Seeder;

/**
 * Seeds Phase 6 Operational ERP permissions across all 11 institutional roles.
 */
class OperationalErpPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'finance.view', 'module' => 'finance', 'name' => 'Lihat Keuangan & Tagihan', 'description' => 'Melihat jenis biaya, tagihan santri, riwayat pembayaran, dan daftar tunggakan.'],
            ['slug' => 'finance.manage_fees', 'module' => 'finance', 'name' => 'Kelola Jenis Biaya & Tagihan', 'description' => 'Membuat jenis biaya, menerbitkan tagihan satuan/massal, dan menetapkan potongan beasiswa.'],
            ['slug' => 'finance.collect_payment', 'module' => 'finance', 'name' => 'Catat Pembayaran Kasir Manual', 'description' => 'Mencatat pembayaran manual di kasir pondok dan menerbitkan kuitansi PDF resmi.'],
            ['slug' => 'finance.void', 'module' => 'finance', 'name' => 'Batalkan (Void) Tagihan/Pembayaran', 'description' => 'Membatalkan tagihan atau bukti bayar keliru dengan alasan wajib dan jejak audit.'],
            ['slug' => 'dormitories.view', 'module' => 'dormitory', 'name' => 'Lihat Gedung & Kamar Asrama', 'description' => 'Melihat daftar gedung asrama, kamar, kapasitas, musyrif, dan penempatan santri.'],
            ['slug' => 'dormitories.manage', 'module' => 'dormitory', 'name' => 'Kelola Asrama & Penempatan Santri', 'description' => 'Mengelola gedung, kamar, dan penempatan/pemindahan kamar santri sesuai gender & kapasitas.'],
            ['slug' => 'attendance.view', 'module' => 'attendance', 'name' => 'Lihat Absensi Santri', 'description' => 'Melihat rekap kehadiran harian/sesi santri.'],
            ['slug' => 'attendance.manage', 'module' => 'attendance', 'name' => 'Catat Absensi Santri', 'description' => 'Mengisi dan memperbarui catatan absensi harian/sesi santri.'],
            ['slug' => 'permissions.view', 'module' => 'permissions', 'name' => 'Lihat Perizinan Pulang/Keluar', 'description' => 'Melihat pengajuan izin keluar/pulang santri dan status keterlambatan kembali.'],
            ['slug' => 'permissions.request', 'module' => 'permissions', 'name' => 'Ajukan Perizinan Santri', 'description' => 'Mengajukan permohonan izin keluar/pulang untuk santri.'],
            ['slug' => 'permissions.approve', 'module' => 'permissions', 'name' => 'Setujui & Catat Kepulangan Izin', 'description' => 'Menyetujui/menolak permohonan izin santri dan mencatat kepulangan aktual.'],
            ['slug' => 'tahfidz.view', 'module' => 'tahfidz', 'name' => 'Lihat Tahfidz & Kegiatan Keagamaan', 'description' => 'Melihat riwayat setoran hafalan santri dan log kegiatan keagamaan pondok.'],
            ['slug' => 'tahfidz.manage', 'module' => 'tahfidz', 'name' => 'Catat Setoran Hafalan Tahfidz', 'description' => 'Mencatat setoran Ziyadah/Murojaah beserta predikat mutu hafalan.'],
            ['slug' => 'religious-activities.manage', 'module' => 'tahfidz', 'name' => 'Catat Kegiatan Keagamaan', 'description' => 'Mencatat pelaksanaan agenda keagamaan dan rekap partisipasi santri.'],
            ['slug' => 'reports.view', 'module' => 'reporting', 'name' => 'Lihat Laporan & Analitik Operasional', 'description' => 'Melihat ringkasan analitik lintas modul Phase 1–6.'],
            ['slug' => 'reports.export', 'module' => 'reporting', 'name' => 'Ekspor Laporan CSV & PDF', 'description' => 'Mengunduh berkas ekspor CSV aman dan ringkasan laporan PDF resmi.'],
            ['slug' => 'portal.operational.view', 'module' => 'portal', 'name' => 'Portal Operasional Santri & Wali', 'description' => 'Melihat tagihan, kuitansi PDF, info kamar asrama, izin, absensi, dan tahfidz milik sendiri/anak tertaut.'],
        ];

        $permissionMap = [];
        foreach ($permissions as $data) {
            $permission = Permission::query()->updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
            $permissionMap[$permission->slug] = $permission->id;
        }

        $staffAll = [
            'finance.view',
            'finance.manage_fees',
            'finance.collect_payment',
            'finance.void',
            'dormitories.view',
            'dormitories.manage',
            'attendance.view',
            'attendance.manage',
            'permissions.view',
            'permissions.request',
            'permissions.approve',
            'tahfidz.view',
            'tahfidz.manage',
            'religious-activities.manage',
            'reports.view',
            'reports.export',
        ];

        $rolePermissions = [
            'super-administrator' => $staffAll,
            'administrator-pondok' => $staffAll,
            'bendahara' => [
                'finance.view',
                'finance.manage_fees',
                'finance.collect_payment',
                'finance.void',
                'reports.view',
                'reports.export',
            ],
            'pengurus-asrama' => [
                'dormitories.view',
                'dormitories.manage',
                'attendance.view',
                'attendance.manage',
                'permissions.view',
                'permissions.request',
                'permissions.approve',
                'tahfidz.view',
                'tahfidz.manage',
                'religious-activities.manage',
            ],
            'pengasuh' => [
                'finance.view',
                'dormitories.view',
                'attendance.view',
                'permissions.view',
                'permissions.approve',
                'tahfidz.view',
                'reports.view',
                'reports.export',
            ],
            'kepala-sekolah' => [
                'finance.view',
                'dormitories.view',
                'attendance.view',
                'permissions.view',
                'permissions.approve',
                'tahfidz.view',
                'reports.view',
                'reports.export',
            ],
            'admin-akademik' => [
                'attendance.view',
                'attendance.manage',
                'permissions.view',
                'permissions.request',
                'tahfidz.view',
                'reports.view',
                'reports.export',
            ],
            'guru-ustaz' => [
                'attendance.view',
                'attendance.manage',
                'permissions.view',
                'permissions.request',
                'tahfidz.view',
                'tahfidz.manage',
                'religious-activities.manage',
            ],
            'wali-kelas' => [
                'attendance.view',
                'attendance.manage',
                'permissions.view',
                'permissions.request',
                'tahfidz.view',
                'tahfidz.manage',
                'religious-activities.manage',
            ],
            'santri' => ['portal.operational.view'],
            'wali-santri' => ['portal.operational.view'],
        ];

        foreach ($rolePermissions as $slug => $slugs) {
            $role = Role::query()->where('slug', $slug)->first();
            if (! $role) {
                continue;
            }

            $ids = collect($slugs)
                ->map(fn (string $perm): ?int => $permissionMap[$perm] ?? null)
                ->filter()
                ->values()
                ->all();

            $role->permissions()->syncWithoutDetaching($ids);
        }
    }
}
