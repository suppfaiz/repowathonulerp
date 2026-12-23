<?php

namespace App\Modules\MasterDataSantri\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

/**
 * Generates pure-PHP institutional Student Biodata PDF sheets with inline private photo and branding.
 */
class StudentBiodataPdfService
{
    public function __construct(
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function generate(Student $student, User $actor): Response
    {
        $student->load([
            'educationUnit:id,code,name',
            'guardians' => fn ($q) => $q->orderByDesc('student_guardians.is_primary_contact'),
        ]);

        $timezone = (string) $this->settingService->get('pondok.timezone', 'Asia/Jakarta');

        $pdf = Pdf::loadView('modules.master-data-santri.students.pdf.biodata', [
            'student' => $student,
            'pondokName' => (string) $this->settingService->get('pondok.name', 'Pondok Pesantren'),
            'pondokAddress' => (string) $this->settingService->get('pondok.address', ''),
            'pondokPhone' => (string) $this->settingService->get('pondok.phone', ''),
            'pondokEmail' => (string) $this->settingService->get('pondok.email', ''),
            'logoDataUri' => $this->privateStorageService->readPrivateAsDataUri($this->settingService->get('branding.logo_path')),
            'studentPhotoDataUri' => $this->privateStorageService->readPrivateAsDataUri($student->photo_path),
            'printedAt' => now()->timezone($timezone)->format('d M Y H:i').' WIB',
            'printedBy' => $actor->name,
        ])->setPaper('a4', 'portrait');

        $this->auditLogService->record(
            event: 'students.biodata_pdf_exported',
            module: 'students',
            description: "Mencetak Biodata PDF santri {$student->full_name} (NIS {$student->nis})",
            actor: $actor,
            auditableType: Student::class,
            auditableId: (string) $student->id,
        );

        return $pdf->download('biodata-santri-'.$student->nis.'.pdf');
    }
}
