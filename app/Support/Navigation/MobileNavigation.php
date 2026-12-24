<?php

namespace App\Support\Navigation;

/**
 * Mobile presentation of the links already authorized by SidebarRegistry.
 */
class MobileNavigation
{
    // Order doubles as the default shortcut order.
    private const SHORTCUTS = [
        'portal.students.index' => ['Profil santri', 'teal'],
        'academic.my' => ['Akademik', 'blue'],
        'portal.billing.index' => ['Billing', 'green'],
        'report-cards.my' => ['Rapor', 'orange'],
        'portal.operational.index' => ['Layanan', 'violet'],
        'master-data.students.index' => ['Santri', 'blue'],
        'master-data.staff.index' => ['Pegawai', 'violet'],
        'academic.classrooms.index' => ['Kelas', 'orange'],
        'attendance.index' => ['Absensi', 'green'],
        'finance.index' => ['Keuangan', 'teal'],
        'finance.reconciliation.index' => ['Rekonsiliasi', 'green'],
        'dormitories.index' => ['Asrama', 'rose'],
        'tahfidz.index' => ['Tahfidz', 'indigo'],
        'ppdb.admin.applicants.index' => ['PPDB', 'amber'],
        'report-cards.grading.index' => ['Input nilai', 'violet'],
        'report-cards.index' => ['Rapor', 'indigo'],
        'academic.schedules.index' => ['Jadwal', 'teal'],
        'permissions.index' => ['Perizinan', 'amber'],
        'reports.index' => ['Laporan', 'blue'],
        'academic.calendar.index' => ['Kalender', 'rose'],
        'academic.curricula.index' => ['Kurikulum', 'indigo'],
        'master-data.guardians.index' => ['Wali santri', 'teal'],
        'assets.index' => ['Aset', 'green'],
        'master-data.education-units.index' => ['Unit', 'violet'],
        'master-data.students.import.form' => ['Impor', 'blue'],
        'academic.progression.index' => ['Kelulusan', 'green'],
        'report-cards.schemes.index' => ['Skema nilai', 'amber'],
        'report-cards.batches.index' => ['Cetak rapor', 'teal'],
        'cms.admin.pages.index' => ['Website', 'blue'],
        'cms.admin.chat.index' => ['Live Chat', 'green'],
        'cms.admin.posts.index' => ['Berita', 'rose'],
        'cms.admin.gallery.index' => ['Galeri', 'violet'],
        'ppdb.admin.waves.index' => ['Gelombang', 'orange'],
        'system.users.index' => ['Pengguna', 'blue'],
        'system.roles.index' => ['Peran', 'violet'],
        'system.settings.edit' => ['Pengaturan', 'teal'],
        'system.settings.email.edit' => ['OTP Email', 'blue'],
        'system.audit-logs.index' => ['Log audit', 'orange'],
        'system.backups.index' => ['Backup', 'green'],
    ];

    /**
     * @return array{items: array, tabs: array}
     */
    public function fromSections(array $sections): array
    {
        $available = collect($sections)->pluck('items')->collapse()->keyBy('route')->except('dashboard');
        $items = [];
        foreach (self::SHORTCUTS as $route => [$label, $color]) {
            if ($available->has($route)) {
                $items[$route] = $available[$route] + ['short' => $label, 'color' => $color];
            }
        }

        $tabs = [];
        foreach (['academic.my', 'academic.schedules.index', 'finance.index', 'attendance.index'] as $route) {
            if (isset($items[$route])) {
                $tabs['left'] = $items[$route];
                break;
            }
        }
        foreach (['portal.billing.index', 'report-cards.my', 'reports.index', 'report-cards.grading.index', 'permissions.index'] as $route) {
            if (isset($items[$route])) {
                $tabs['right'] = $items[$route];
                break;
            }
        }

        return compact('items', 'tabs');
    }
}
