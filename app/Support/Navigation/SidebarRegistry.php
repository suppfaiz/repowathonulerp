<?php

namespace App\Support\Navigation;

use App\Modules\CoreSystem\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/**
 * Builds the permission-filtered sidebar navigation structure for the authenticated user.
 */
class SidebarRegistry
{
    /**
     * @return list<array{group: string, items: list<array{label: string, route: string, active: string, icon: string}>}>
     */
    public function forUser(User $user): array
    {
        $definitions = [
            [
                'group' => 'Utama',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'route' => 'dashboard',
                        'active' => 'dashboard',
                        'icon' => 'layout-dashboard',
                        'permission' => 'dashboard.view',
                    ],
                    [
                        'label' => $user->hasRole('wali-santri') ? 'Profil Anak' : 'Profil Santri',
                        'route' => 'portal.students.index',
                        'active' => 'portal.students.*',
                        'icon' => 'graduation-cap',
                        'permission' => 'portal.students.view',
                        'roles' => ['santri', 'wali-santri'],
                    ],
                    [
                        'label' => $user->hasRole('wali-santri') ? 'Akademik Anak' : 'Akademik Saya',
                        'route' => 'academic.my',
                        'active' => 'academic.my',
                        'icon' => 'book-open',
                        'permission' => ['portal.schedules.view', 'portal.enrollments.view'],
                        'roles' => ['santri', 'wali-santri'],
                    ],
                    [
                        'label' => $user->hasRole('wali-santri') ? 'Rapor Anak' : 'Rapor Saya',
                        'route' => 'report-cards.my',
                        'active' => 'report-cards.my',
                        'icon' => 'award',
                        'permission' => 'portal.report-cards.view',
                        'roles' => ['santri', 'wali-santri'],
                    ],
                    [
                        'label' => 'Billing',
                        'route' => 'portal.billing.index',
                        'active' => 'portal.billing.*',
                        'icon' => 'wallet',
                        'permission' => 'portal.operational.view',
                        'roles' => ['wali-santri'],
                    ],
                    [
                        'label' => 'Layanan Santri',
                        'route' => 'portal.operational.index',
                        'active' => 'portal.operational.*',
                        'icon' => 'layers',
                        'permission' => 'portal.operational.view',
                        'roles' => ['santri', 'wali-santri'],
                    ],
                ],
            ],
            [
                'group' => 'Master Data',
                'items' => [
                    [
                        'label' => 'Data Santri',
                        'route' => 'master-data.students.index',
                        'active' => 'master-data.students.*',
                        'icon' => 'graduation-cap',
                        'permission' => 'students.view',
                    ],
                    [
                        'label' => 'Wali Santri',
                        'route' => 'master-data.guardians.index',
                        'active' => 'master-data.guardians.*',
                        'icon' => 'user-check',
                        'permission' => 'guardians.view',
                    ],
                    [
                        'label' => 'Guru & Pegawai',
                        'route' => 'master-data.staff.index',
                        'active' => 'master-data.staff.*',
                        'icon' => 'users',
                        'permission' => 'staff.view',
                    ],
                    [
                        'label' => 'Unit Pendidikan',
                        'route' => 'master-data.education-units.index',
                        'active' => 'master-data.education-units.*',
                        'icon' => 'layers',
                        'permission' => 'education-units.view',
                    ],
                    [
                        'label' => 'Aset Pondok',
                        'route' => 'assets.index',
                        'active' => 'assets.*',
                        'icon' => 'package',
                        'permission' => 'view-asset-register',
                    ],
                    [
                        'label' => 'Impor Santri',
                        'route' => 'master-data.students.import.form',
                        'active' => 'master-data.students.import.*',
                        'icon' => 'upload',
                        'permission' => 'students.import',
                    ],
                ],
            ],
            [
                'group' => 'Akademik',
                'items' => [
                    [
                        'label' => 'Kalender Akademik',
                        'route' => 'academic.calendar.index',
                        'active' => 'academic.calendar.*',
                        'icon' => 'calendar',
                        'permission' => 'academic-years.view',
                    ],
                    [
                        'label' => 'Kurikulum & Mapel',
                        'route' => 'academic.curricula.index',
                        'active' => 'academic.curricula.*',
                        'icon' => 'book-open',
                        'permission' => 'curricula.view',
                    ],
                    [
                        'label' => 'Kelas & Penugasan',
                        'route' => 'academic.classrooms.index',
                        'active' => 'academic.classrooms.*',
                        'icon' => 'layers',
                        'permission' => 'classrooms.view',
                    ],
                    [
                        'label' => 'Jadwal Pelajaran',
                        'route' => 'academic.schedules.index',
                        'active' => 'academic.schedules.*',
                        'icon' => 'clock',
                        'permission' => 'schedules.view',
                    ],
                    [
                        'label' => 'Kenaikan & Kelulusan',
                        'route' => 'academic.progression.index',
                        'active' => 'academic.progression.*',
                        'icon' => 'graduation-cap',
                        'permission' => 'progression.manage',
                    ],
                ],
            ],
            [
                'group' => 'Rapor Online',
                'items' => [
                    [
                        'label' => 'Skema Penilaian',
                        'route' => 'report-cards.schemes.index',
                        'active' => 'report-cards.schemes.*',
                        'icon' => 'award',
                        'permission' => 'grading-schemes.view',
                    ],
                    [
                        'label' => 'Input Nilai Guru',
                        'route' => 'report-cards.grading.index',
                        'active' => 'report-cards.grading.*',
                        'icon' => 'clipboard-check',
                        'permission' => 'scores.enter',
                    ],
                    [
                        'label' => 'Verifikasi & Rapor',
                        'route' => 'report-cards.index',
                        'active' => 'report-cards.index|report-cards.show',
                        'icon' => 'file-text',
                        'permission' => 'report-cards.view',
                        'exclude_roles' => ['santri', 'wali-santri'],
                    ],
                    [
                        'label' => 'Cetak Massal PDF',
                        'route' => 'report-cards.batches.index',
                        'active' => 'report-cards.batches.*',
                        'icon' => 'printer',
                        'permission' => 'report-cards.export',
                        'exclude_roles' => ['santri', 'wali-santri'],
                    ],
                ],
            ],
            [
                'group' => 'Website CMS',
                'items' => [
                    [
                        'label' => 'Live Chat',
                        'route' => 'cms.admin.chat.index',
                        'active' => 'cms.admin.chat.*',
                        'icon' => 'message-circle',
                        'permission' => 'manage-website-chat',
                    ],
                    [
                        'label' => 'Halaman & Profil',
                        'route' => 'cms.admin.pages.index',
                        'active' => 'cms.admin.pages.*',
                        'icon' => 'globe',
                        'permission' => 'cms.pages.view',
                    ],
                    [
                        'label' => 'Berita & Pengumuman',
                        'route' => 'cms.admin.posts.index',
                        'active' => 'cms.admin.posts.*',
                        'icon' => 'newspaper',
                        'permission' => 'cms.posts.view',
                    ],
                    [
                        'label' => 'Galeri Foto',
                        'route' => 'cms.admin.gallery.index',
                        'active' => 'cms.admin.gallery.*',
                        'icon' => 'image',
                        'permission' => 'cms.gallery.view',
                    ],
                ],
            ],
            [
                'group' => 'PPDB Online',
                'items' => [
                    [
                        'label' => 'Gelombang PPDB',
                        'route' => 'ppdb.admin.waves.index',
                        'active' => 'ppdb.admin.waves.*',
                        'icon' => 'calendar',
                        'permission' => 'ppdb.waves.view',
                    ],
                    [
                        'label' => 'Data Pendaftar',
                        'route' => 'ppdb.admin.applicants.index',
                        'active' => 'ppdb.admin.applicants.*',
                        'icon' => 'user-plus',
                        'permission' => 'ppdb.applicants.view',
                    ],
                ],
            ],
            [
                'group' => 'Keuangan Pondok',
                'items' => [
                    [
                        'label' => 'Tagihan & Kasir',
                        'route' => 'finance.index',
                        'active' => 'finance.index|finance.invoices.*|finance.payments.*|finance.fee-types.*',
                        'icon' => 'wallet',
                        'permission' => 'finance.view',
                    ],
                    [
                        'label' => 'Rekonsiliasi',
                        'route' => 'finance.reconciliation.index',
                        'active' => 'finance.reconciliation.*',
                        'icon' => 'clipboard-check',
                        'permission' => 'finance.collect_payment',
                    ],
                ],
            ],
            [
                'group' => 'Asrama & Kesantrian',
                'items' => [
                    [
                        'label' => 'Gedung & Kamar Asrama',
                        'route' => 'dormitories.index',
                        'active' => 'dormitories.*',
                        'icon' => 'building-2',
                        'permission' => 'dormitories.view',
                    ],
                    [
                        'label' => 'Absensi Santri',
                        'route' => 'attendance.index',
                        'active' => 'attendance.*',
                        'icon' => 'clipboard-check',
                        'permission' => 'attendance.view',
                    ],
                    [
                        'label' => 'Perizinan Pulang',
                        'route' => 'permissions.index',
                        'active' => 'permissions.*',
                        'icon' => 'clock',
                        'permission' => 'permissions.view',
                    ],
                    [
                        'label' => 'Tahfidz & Keagamaan',
                        'route' => 'tahfidz.index',
                        'active' => 'tahfidz.*',
                        'icon' => 'book-open',
                        'permission' => 'tahfidz.view',
                    ],
                ],
            ],
            [
                'group' => 'Laporan & Portal',
                'items' => [
                    [
                        'label' => 'Laporan & Analitik',
                        'route' => 'reports.index',
                        'active' => 'reports.*',
                        'icon' => 'bar-chart-3',
                        'permission' => 'reports.view',
                    ],
                ],
            ],
            [
                'group' => 'Sistem & Keamanan',
                'items' => [
                    [
                        'label' => 'Manajemen Pengguna',
                        'route' => 'system.users.index',
                        'active' => 'system.users.*',
                        'icon' => 'users',
                        'permission' => 'users.view',
                    ],
                    [
                        'label' => 'Peran & Hak Akses',
                        'route' => 'system.roles.index',
                        'active' => 'system.roles.*',
                        'icon' => 'shield-check',
                        'permission' => 'roles.view',
                    ],
                    [
                        'label' => 'Pengaturan Pondok',
                        'route' => 'system.settings.edit',
                        'active' => 'system.settings.edit',
                        'icon' => 'settings',
                        'permission' => 'settings.view',
                    ],
                    [
                        'label' => 'OTP Email Global',
                        'route' => 'system.settings.email.edit',
                        'active' => 'system.settings.email.*',
                        'icon' => 'mail',
                        'permission' => 'settings.view',
                    ],
                    [
                        'label' => 'Log Audit Keamanan',
                        'route' => 'system.audit-logs.index',
                        'active' => 'system.audit-logs.*',
                        'icon' => 'file-text',
                        'permission' => 'audit-logs.view',
                    ],
                    [
                        'label' => 'Backup & Pemulihan',
                        'route' => 'system.backups.index',
                        'active' => 'system.backups.*',
                        'icon' => 'hard-drive',
                        'permission' => 'backups.view',
                    ],
                ],
            ],
        ];

        $filtered = [];

        foreach ($definitions as $section) {
            $visibleItems = [];

            foreach ($section['items'] as $item) {
                if ($item['route'] === 'finance.reconciliation.index' && ! $user->can('finance.view')) {
                    continue;
                }
                $passesRoleFilter = ! isset($item['roles'])
                    || collect($item['roles'])->contains(fn (string $role): bool => $user->hasRole($role));
                $passesExcludeFilter = ! isset($item['exclude_roles'])
                    || ! collect($item['exclude_roles'])->contains(fn (string $role): bool => $user->hasRole($role));

                if ($passesRoleFilter && $passesExcludeFilter && Route::has($item['route']) && Gate::forUser($user)->any((array) $item['permission'])) {
                    $visibleItems[] = [
                        'label' => $item['label'],
                        'route' => $item['route'],
                        'active' => $item['active'],
                        'icon' => $item['icon'],
                    ];
                }
            }

            if ($visibleItems !== []) {
                $filtered[] = [
                    'group' => $section['group'],
                    'items' => $visibleItems,
                ];
            }
        }

        return $filtered;
    }
}
