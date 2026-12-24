<?php

namespace App\Modules\CoreSystem\Services;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use App\Modules\SystemSettingsAudit\Models\BackupLog;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use App\Modules\WebsiteCms\Models\CmsPost;
use App\Modules\WebsiteCms\Services\ChatSchema;
use App\Modules\WebsiteCms\Services\WebsiteChat;

/**
 * Provides lightweight, indexed role-adapted dashboard summary metrics.
 */
class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function buildForUser(User $user): array
    {
        $user->loadMissing('roles');
        $isAdminViewer = $user->can('users.view') || $user->can('audit-logs.view');

        $cards = [];

        if ($user->can('users.view')) {
            $cards[] = [
                'label' => 'Pengguna Aktif',
                'route' => 'system.users.index',
                'section' => 'Sistem',
                'value' => User::query()->where('is_active', true)->count(),
                'hint' => 'Total akun aktif pada sistem',
                'icon' => 'users',
                'tone' => 'primary',
            ];
            $cards[] = [
                'label' => 'Peran Kelembagaan',
                'route' => 'system.roles.index',
                'section' => 'Sistem',
                'value' => Role::query()->count(),
                'hint' => 'Struktur otoritas RBAC',
                'icon' => 'shield-check',
                'tone' => 'success',
            ];
        }

        if (class_exists(Student::class) && ($user->can('students.create') || $user->can('users.view'))) {
            $cards[] = [
                'label' => 'Santri Aktif',
                'route' => 'master-data.students.index',
                'mobileRank' => 1,
                'value' => Student::query()->where('status', 'aktif')->count(),
                'hint' => 'Total santri berstatus aktif',
                'icon' => 'graduation-cap',
                'tone' => 'primary',
            ];
        }

        if (class_exists(StaffMember::class) && ($user->can('staff.manage') || $user->can('users.view'))) {
            $cards[] = [
                'label' => 'Guru & Pegawai',
                'route' => 'master-data.staff.index',
                'mobileRank' => 2,
                'value' => StaffMember::query()->where('employment_status', '!=', 'nonaktif')->count(),
                'hint' => 'Tenaga pendidik & kependidikan aktif',
                'icon' => 'user-check',
                'tone' => 'success',
            ];
        }

        if ($user->can('education-units.manage')) {
            $cards[] = [
                'label' => 'Unit Pendidikan',
                'route' => 'master-data.education-units.index',
                'value' => EducationUnit::query()->where('is_active', true)->count(),
                'hint' => 'Satuan formal, diniyah, & tahfidz',
                'icon' => 'layers',
                'tone' => 'primary',
            ];
        }

        if (class_exists(AcademicYear::class) && $user->can('academic-years.view')) {
            $activeYear = AcademicYear::query()->active()->first();
            $activeSemester = class_exists(Semester::class) ? Semester::query()->active()->first() : null;
            $cards[] = [
                'label' => 'Periode Akademik Aktif',
                'route' => 'academic.calendar.index',
                'section' => 'Akademik',
                'value' => $activeYear?->code ?? 'Belum Aktif',
                'hint' => $activeSemester ? $activeSemester->name : 'Aktifkan semester pada menu Kalender Akademik',
                'icon' => 'calendar',
                'tone' => $activeYear ? 'success' : 'warning',
            ];
        }

        if (class_exists(Classroom::class) && $user->can('classrooms.view') && ! $user->hasRole('santri') && ! $user->hasRole('wali-santri')) {
            $activeYearId = $activeYear->id ?? (class_exists(AcademicYear::class) ? AcademicYear::query()->active()->value('id') : null);
            $classroomCount = Classroom::query()
                ->where('is_active', true)
                ->when($activeYearId, fn ($q) => $q->where('academic_year_id', $activeYearId))
                ->count();
            $cards[] = [
                'label' => 'Kelas / Rombel Aktif',
                'route' => 'academic.classrooms.index',
                'mobileRank' => 3,
                'value' => $classroomCount,
                'hint' => 'Rombongan belajar pada tahun ajaran berjalan',
                'icon' => 'book-open',
                'tone' => 'primary',
            ];
        }

        if ($user->can('audit-logs.view')) {
            $cards[] = [
                'label' => 'Aktivitas Audit (24 Jam)',
                'route' => 'system.audit-logs.index',
                'section' => 'Sistem',
                'value' => AuditLog::query()->where('created_at', '>=', now()->subDay())->count(),
                'hint' => 'Peristiwa keamanan & perubahan data',
                'icon' => 'file-text',
                'tone' => 'warning',
            ];
        }

        if ($user->can('backups.view')) {
            $latestBackup = BackupLog::query()->where('status', 'completed')->latest('created_at')->first();
            $cards[] = [
                'label' => 'Backup Terakhir',
                'route' => 'system.backups.index',
                'section' => 'Sistem',
                'value' => $latestBackup?->created_at?->format('d M Y H:i') ?? 'Belum ada',
                'hint' => $latestBackup ? 'Status: Selesai di penyimpanan privat' : 'Jalankan backup pertama dari menu Backup',
                'icon' => 'hard-drive',
                'tone' => $latestBackup ? 'success' : 'warning',
            ];
        }

        if (class_exists(Student::class) && ! $isAdminViewer && $user->hasRole('wali-santri') && $user->can('portal.students.view')) {
            $linkedCount = Student::query()
                ->forPortalUser($user)
                ->count();
            $cards[] = [
                'label' => 'Santri Tertaut',
                'route' => 'portal.students.index',
                'mobileRank' => 1,
                'value' => $linkedCount,
                'hint' => 'Anak/santri yang terhubung dengan akun Anda',
                'icon' => 'graduation-cap',
                'tone' => 'primary',
            ];
        }

        if (class_exists(StudentEnrollment::class) && ! $isAdminViewer && $user->hasAnyRole(['santri', 'wali-santri']) && $user->can('portal.enrollments.view')) {
            $activeEnrollments = StudentEnrollment::query()
                ->active()
                ->whereHas('student', fn ($q) => $q->forPortalUser($user))
                ->count();
            $cards[] = [
                'label' => 'Kelas Aktif',
                'route' => 'academic.my',
                'mobileRank' => 2,
                'value' => $activeEnrollments,
                'hint' => 'Penempatan rombel & jadwal pelajaran aktif',
                'icon' => 'clock',
                'tone' => 'success',
            ];
        }

        if (class_exists(ReportCard::class) && ! $isAdminViewer && $user->hasAnyRole(['santri', 'wali-santri']) && $user->can('portal.report-cards.view')) {
            $publishedReports = ReportCard::query()
                ->published()
                ->whereHas('student', fn ($q) => $q->forPortalUser($user))
                ->count();
            $cards[] = [
                'label' => 'Rapor Terpublikasi',
                'route' => 'report-cards.my',
                'mobileRank' => 3,
                'value' => $publishedReports,
                'hint' => 'Rapor resmi yang siap dilihat & diunduh',
                'icon' => 'award',
                'tone' => $publishedReports > 0 ? 'success' : 'warning',
            ];
        }

        if (class_exists(ReportCard::class) && $user->can('report-cards.view') && ! $user->hasRole('santri') && ! $user->hasRole('wali-santri')) {
            $activeSemesterId = $activeSemester->id ?? (class_exists(Semester::class) ? Semester::query()->active()->value('id') : null);
            $pendingVerification = ReportCard::query()
                ->when($activeSemesterId, fn ($q) => $q->where('semester_id', $activeSemesterId))
                ->whereIn('status', [ReportCard::STATUS_DRAFT, ReportCard::STATUS_VERIFIED, ReportCard::STATUS_APPROVED])
                ->count();
            $publishedCount = ReportCard::query()
                ->when($activeSemesterId, fn ($q) => $q->where('semester_id', $activeSemesterId))
                ->where('status', ReportCard::STATUS_PUBLISHED)
                ->count();
            $cards[] = [
                'label' => 'Rapor Semester Berjalan',
                'route' => 'report-cards.index',
                'section' => 'Akademik',
                'value' => "{$publishedCount} Terbit",
                'hint' => "{$pendingVerification} menunggu verifikasi/finalisasi",
                'icon' => 'clipboard-check',
                'tone' => 'primary',
            ];
        }

        if (class_exists(GradingScheme::class) && $user->can('grading-schemes.manage')) {
            $cards[] = [
                'label' => 'Skema Nilai Aktif',
                'route' => 'report-cards.schemes.index',
                'section' => 'Akademik',
                'value' => GradingScheme::query()->active()->count(),
                'hint' => 'Konfigurasi bobot 100% per unit',
                'icon' => 'award',
                'tone' => 'success',
            ];
        }

        if (class_exists(PpdbApplicant::class) && $user->can('ppdb.applicants.view')) {
            $pendingPpdb = PpdbApplicant::query()->where('status', PpdbApplicant::STATUS_PENDING)->count();
            $acceptedPpdb = PpdbApplicant::query()->where('status', PpdbApplicant::STATUS_ACCEPTED)->count();
            $cards[] = [
                'label' => 'Pendaftar PPDB',
                'route' => 'ppdb.admin.applicants.index',
                'section' => 'Operasional',
                'value' => "{$acceptedPpdb} Diterima",
                'hint' => "{$pendingPpdb} menunggu verifikasi berkas",
                'icon' => 'user-plus',
                'tone' => $pendingPpdb > 0 ? 'warning' : 'success',
            ];
        }

        if (class_exists(CmsPost::class) && $user->can('cms.posts.view')) {
            $publishedPosts = CmsPost::query()->published()->count();
            $cards[] = [
                'label' => 'Artikel Website Terbit',
                'route' => 'cms.admin.posts.index',
                'section' => 'Operasional',
                'value' => $publishedPosts,
                'hint' => 'Berita & pengumuman aktif di website',
                'icon' => 'newspaper',
                'tone' => 'primary',
            ];
        }

        if (class_exists(StudentInvoice::class) && $user->can('finance.view')) {
            $openInvoices = StudentInvoice::query()
                ->whereIn('status', [StudentInvoice::STATUS_UNPAID, StudentInvoice::STATUS_PARTIAL])
                ->count();
            $cards[] = [
                'label' => 'Tagihan Belum Lunas',
                'route' => 'finance.index',
                'section' => 'Operasional',
                'mobileRank' => 4,
                'value' => $openInvoices,
                'hint' => 'Tagihan aktif & cicilan berjalan',
                'icon' => 'wallet',
                'tone' => $openInvoices > 0 ? 'warning' : 'success',
            ];
        }

        if (class_exists(DormitoryPlacement::class) && $user->can('dormitories.view')) {
            $cards[] = [
                'label' => 'Penghuni Asrama Aktif',
                'route' => 'dormitories.index',
                'section' => 'Operasional',
                'mobileRank' => 5,
                'value' => DormitoryPlacement::query()->where('status', DormitoryPlacement::STATUS_ACTIVE)->count(),
                'hint' => 'Santri menempati kamar aktif',
                'icon' => 'building-2',
                'tone' => 'primary',
            ];
        }

        if (class_exists(TahfidzRecord::class) && $user->can('tahfidz.view') && ! $user->hasRole('santri') && ! $user->hasRole('wali-santri')) {
            $cards[] = [
                'label' => 'Setoran Tahfidz Tercatat',
                'route' => 'tahfidz.index',
                'section' => 'Akademik',
                'mobileRank' => 6,
                'value' => TahfidzRecord::query()->count(),
                'hint' => 'Total riwayat Ziyadah & Murojaah',
                'icon' => 'book-open',
                'tone' => 'success',
            ];
        }

        if ($cards === []) {
            $cards[] = [
                'label' => 'Status Akun',
                'value' => $user->is_active ? 'Aktif' : 'Nonaktif',
                'hint' => 'Peran: '.$user->roles->pluck('name')->implode(', '),
                'icon' => 'user',
                'tone' => 'success',
            ];
            $cards[] = [
                'label' => 'Keamanan MFA',
                'value' => $user->hasMfaEnabled() ? 'Aktif' : 'Belum Aktif',
                'hint' => 'Autentikasi dua faktor TOTP',
                'icon' => 'key-round',
                'tone' => $user->hasMfaEnabled() ? 'success' : 'warning',
            ];
        }

        $recentAudits = $user->can('audit-logs.view')
            ? AuditLog::query()->latest('created_at')->limit(5)->get()
            : collect();

        $announcements = $user->can('audit-logs.view')
            ? collect()
            : CmsPost::query()->published()
                ->where('type', CmsPost::TYPE_ANNOUNCEMENT)
                ->latest('published_at')->latest('id')->limit(3)
                ->get(['public_id', 'title', 'published_at']);

        return [
            'securityAlerts' => $user->can('backups.view') ? \App\Modules\SystemSettingsAudit\Services\ProtectionStatus::alerts() : [],
            'pendingChats' => $user->can('manage-website-chat') && ChatSchema::ready() ? WebsiteChat::pendingCount() : 0,
            'announcements' => $announcements,
            'isAdminViewer' => $isAdminViewer,
            'cards' => $cards,
            'recentAudits' => $recentAudits,
            'roleNames' => $user->roles->pluck('name')->all(),
        ];
    }
}
