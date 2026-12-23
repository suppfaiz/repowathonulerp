<?php

namespace App\Modules\MasterDataPegawai\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use App\Support\Spreadsheets\SpreadsheetSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exports filtered staff/teacher directories to CSV/XLSX (OpenSpout) or PDF (DomPDF).
 */
class StaffExportService
{
    public const MAX_PDF_ROWS = 500;

    public function __construct(
        private readonly SpreadsheetSanitizer $sanitizer,
        private readonly AuditLogService $auditLogService,
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function export(string $format, array $filters, User $actor): Response
    {
        $format = in_array(strtolower($format), ['xlsx', 'csv', 'pdf'], true) ? strtolower($format) : 'xlsx';

        $query = $this->filteredQuery($filters);

        if ($format === 'pdf') {
            $count = (clone $query)->count();
            if ($count > self::MAX_PDF_ROWS) {
                throw ValidationException::withMessages([
                    'format' => 'Ekspor PDF SDM dibatasi maksimal '.self::MAX_PDF_ROWS.' baris. Gunakan filter atau ekspor ke Excel/CSV.',
                ]);
            }

            $staffMembers = $query->orderBy('full_name')->get();

            $this->recordAudit('pdf', $filters, $staffMembers->count(), $actor);

            $timezone = (string) $this->settingService->get('pondok.timezone', 'Asia/Jakarta');
            $pdf = Pdf::loadView('modules.master-data-pegawai.staff.pdf.directory', [
                'staffMembers' => $staffMembers,
                'pondokName' => (string) $this->settingService->get('pondok.name', 'Pondok Pesantren'),
                'pondokAddress' => (string) $this->settingService->get('pondok.address', ''),
                'logoDataUri' => $this->privateStorageService->readPrivateAsDataUri($this->settingService->get('branding.logo_path')),
                'printedAt' => now()->timezone($timezone)->format('d M Y H:i').' WIB',
                'printedBy' => $actor->name,
            ])->setPaper('a4', 'landscape');

            return $pdf->download('direktori-sdm-'.now()->format('Ymd-His').'.pdf');
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'exp_staff_');
        $tmpPath = $tmpBase.'.'.$format;
        @unlink($tmpBase);

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues([
            'NIP/NIY',
            'Nama Lengkap',
            'L/P',
            'Kategori SDM',
            'Status Kepegawaian',
            'Unit Tugas Utama',
            'NUPTK',
            'Bidang Ajar',
            'Departemen',
            'Jabatan',
            'Telepon',
            'Email',
        ]));

        $rowCount = 0;
        $query->orderBy('full_name')->chunk(250, function ($records) use ($writer, &$rowCount): void {
            foreach ($records as $staff) {
                $cells = $this->sanitizer->sanitizeRow([
                    $staff->employee_number ?? '',
                    $staff->full_name,
                    $staff->gender,
                    StaffMember::PERSONNEL_CATEGORIES[$staff->personnel_category] ?? $staff->personnel_category,
                    StaffMember::EMPLOYMENT_STATUSES[$staff->employment_status] ?? $staff->employment_status,
                    $staff->teacher?->primaryEducationUnit?->code ?? '',
                    $staff->teacher?->nuptk ?? '',
                    $staff->teacher?->teaching_specialty ?? '',
                    $staff->employee?->department ?? '',
                    $staff->employee?->position_title ?? '',
                    $staff->phone ?? '',
                    $staff->email ?? '',
                ]);
                $writer->addRow(Row::fromValues($cells));
                $rowCount++;
            }
        });

        $writer->close();

        $this->recordAudit($format, $filters, $rowCount, $actor);

        return response()->download(
            $tmpPath,
            'direktori-sdm-'.now()->format('Ymd-His').'.'.$format,
            ['X-Content-Type-Options' => 'nosniff']
        )->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return StaffMember::query()
            ->with(['teacher.primaryEducationUnit:id,code,name', 'employee'])
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('employee_number', 'like', $term)
                        ->orWhere('phone', 'like', $term);
                });
            })
            ->when(! empty($filters['personnel_category']), fn (Builder $q) => $q->where('personnel_category', (string) $filters['personnel_category']))
            ->when(! empty($filters['employment_status']), fn (Builder $q) => $q->where('employment_status', (string) $filters['employment_status']))
            ->when(! empty($filters['unit_id']), fn (Builder $q) => $q->whereHas('teacher', fn ($t) => $t->where('primary_education_unit_id', (int) $filters['unit_id'])));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function recordAudit(string $format, array $filters, int $rowCount, User $actor): void
    {
        $this->auditLogService->record(
            event: 'staff.exported',
            module: 'staff',
            description: "Mengekspor {$rowCount} data guru/pegawai ke format ".strtoupper($format),
            actor: $actor,
            auditableType: StaffMember::class,
            newValues: [
                'format' => $format,
                'row_count' => $rowCount,
                'filters' => array_filter($filters, fn (mixed $v): bool => $v !== null && $v !== ''),
            ],
        );
    }
}
