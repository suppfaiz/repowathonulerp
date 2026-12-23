<?php

namespace App\Modules\ManajemenAkademik\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\MasterDataPegawai\Models\Teacher;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generates shared-hosting-compatible weekly timetable PDFs via DomPDF.
 */
class SchedulePdfService
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function generateTimetable(
        Semester $semester,
        ?Classroom $classroom,
        ?Teacher $teacher,
        User $actor
    ): Response {
        $slots = ScheduleSlot::query()
            ->with(['classroom.educationUnit', 'subject', 'teacher.staffMember'])
            ->where('semester_id', $semester->id)
            ->when($classroom !== null, fn ($q) => $q->where('classroom_id', $classroom->id))
            ->when($teacher !== null, fn ($q) => $q->where('teacher_id', $teacher->id))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $timezone = (string) $this->settingService->get('pondok.timezone', 'Asia/Jakarta');

        $subtitle = match (true) {
            $classroom !== null => "Kelas {$classroom->name} ({$classroom->educationUnit?->code})",
            $teacher !== null => 'Guru: '.($teacher->staffMember?->full_name ?? '-'),
            default => 'Seluruh Kelas',
        };

        $pdf = Pdf::loadView('modules.academic.schedules.pdf.timetable', [
            'semester' => $semester->loadMissing('academicYear'),
            'classroom' => $classroom?->loadMissing(['educationUnit', 'homeroomTeacher.staffMember']),
            'teacher' => $teacher?->loadMissing('staffMember'),
            'subtitle' => $subtitle,
            'days' => ScheduleSlot::DAYS_OF_WEEK,
            'slotsByDay' => $slots,
            'pondokName' => (string) $this->settingService->get('pondok.name', 'Pondok Pesantren'),
            'pondokAddress' => (string) $this->settingService->get('pondok.address', ''),
            'logoDataUri' => $this->privateStorageService->readPrivateAsDataUri($this->settingService->get('branding.logo_path')),
            'printedAt' => now()->timezone($timezone)->format('d M Y H:i').' WIB',
            'printedBy' => $actor->name,
        ])->setPaper('a4', 'landscape');

        $this->auditLogService->record(
            event: 'schedule.pdf_exported',
            module: 'academic',
            description: "Mengunduh jadwal pelajaran PDF ({$subtitle}, {$semester->name})",
            actor: $actor,
            auditableType: Semester::class,
            auditableId: (string) $semester->id,
        );

        $fileSlug = $classroom?->code ?? ($teacher ? 'guru-'.$teacher->id : 'jadwal-pondok');

        return $pdf->stream("jadwal-{$fileSlug}.pdf");
    }
}
