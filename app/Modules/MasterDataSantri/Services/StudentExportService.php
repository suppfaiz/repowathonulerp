<?php

namespace App\Modules\MasterDataSantri\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Policies\StudentPolicy;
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
 * Exports filtered student lists to CSV/XLSX (OpenSpout + formula injection defense) or PDF (DomPDF).
 */
class StudentExportService
{
    public const MAX_PDF_ROWS = 500;

    public function __construct(
        private readonly SpreadsheetSanitizer $sanitizer,
        private readonly AuditLogService $auditLogService,
        private readonly SettingService $settingService,
        private readonly PrivateStorageService $privateStorageService,
        private readonly StudentPolicy $studentPolicy,
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function export(string $format, array $filters, User $actor): Response
    {
        $format = in_array(strtolower($format), ['xlsx', 'csv', 'pdf'], true) ? strtolower($format) : 'xlsx';

        $query = $this->filteredQuery($filters, $actor);

        if ($format === 'pdf') {
            $count = (clone $query)->count();
            if ($count > self::MAX_PDF_ROWS) {
                throw ValidationException::withMessages([
                    'format' => 'Ekspor PDF dibatasi maksimal '.self::MAX_PDF_ROWS.' data santri. Gunakan filter lebih spesifik atau pilih format Excel/CSV.',
                ]);
            }

            $students = $query->orderBy('full_name')->get();

            $this->recordAudit('pdf', $filters, $students->count(), $actor);

            $timezone = (string) $this->settingService->get('pondok.timezone', 'Asia/Jakarta');
            $pdf = Pdf::loadView('modules.master-data-santri.students.pdf.directory', [
                'students' => $students,
                'pondokName' => (string) $this->settingService->get('pondok.name', 'Pondok Pesantren'),
                'pondokAddress' => (string) $this->settingService->get('pondok.address', ''),
                'logoDataUri' => $this->privateStorageService->readPrivateAsDataUri($this->settingService->get('branding.logo_path')),
                'printedAt' => now()->timezone($timezone)->format('d M Y H:i').' WIB',
                'printedBy' => $actor->name,
            ])->setPaper('a4', 'landscape');

            return $pdf->download('direktori-santri-'.now()->format('Ymd-His').'.pdf');
        }

        $tmpBase = tempnam(sys_get_temp_dir(), 'exp_santri_');
        $tmpPath = $tmpBase.'.'.$format;
        @unlink($tmpBase);

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues([
            'NIS',
            'NISN',
            'Nama Lengkap',
            'L/P',
            'Unit Pendidikan',
            'Kelas',
            'Asrama',
            'Tahun Masuk',
            'Status',
            'Kota/Kabupaten',
            'Wali Utama',
            'Telepon Wali',
        ]));

        $rowCount = 0;
        $query->orderBy('full_name')->chunk(250, function ($students) use ($writer, &$rowCount): void {
            foreach ($students as $student) {
                $primaryGuardian = $student->guardians->first();
                $cells = $this->sanitizer->sanitizeRow([
                    $student->nis,
                    $student->nisn ?? '',
                    $student->full_name,
                    $student->gender,
                    $student->educationUnit?->code ?? '',
                    $student->current_class_label ?? '',
                    $student->current_dormitory_label ?? '',
                    (string) $student->entry_year,
                    $student->status,
                    $student->city ?? '',
                    $primaryGuardian?->full_name ?? '',
                    $primaryGuardian?->phone ?? '',
                ]);
                $writer->addRow(Row::fromValues($cells));
                $rowCount++;
            }
        });

        $writer->close();

        $this->recordAudit($format, $filters, $rowCount, $actor);

        return response()->download(
            $tmpPath,
            'direktori-santri-'.now()->format('Ymd-His').'.'.$format,
            ['X-Content-Type-Options' => 'nosniff']
        )->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters, User $actor): Builder
    {
        $query = Student::query()->with([
            'educationUnit:id,code,name',
            'guardians:id,full_name,phone',
        ]);

        if (! $this->studentPolicy->hasBroadAccess($actor)) {
            $query->where(function (Builder $scope) use ($actor): void {
                $scope->where('user_id', $actor->id)
                    ->orWhereHas('guardians', fn ($g) => $g->where('user_id', $actor->id));
            });
        } elseif (($filters['archived'] ?? '') === 'archived' && $actor->can('students.archive')) {
            $query->onlyTrashed();
        }

        $search = trim((string) ($filters['search'] ?? ''));

        return $query
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function (Builder $sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('nis', 'like', $term)
                        ->orWhere('nisn', 'like', $term);
                });
            })
            ->when(! empty($filters['unit_id']), fn (Builder $q) => $q->where('education_unit_id', (int) $filters['unit_id']))
            ->when(! empty($filters['gender']), fn (Builder $q) => $q->where('gender', (string) $filters['gender']))
            ->when(! empty($filters['entry_year']), fn (Builder $q) => $q->where('entry_year', (int) $filters['entry_year']))
            ->when(! empty($filters['status']), fn (Builder $q) => $q->where('status', (string) $filters['status']));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function recordAudit(string $format, array $filters, int $rowCount, User $actor): void
    {
        $this->auditLogService->record(
            event: 'students.exported',
            module: 'students',
            description: "Mengekspor {$rowCount} data santri ke format ".strtoupper($format),
            actor: $actor,
            auditableType: Student::class,
            newValues: [
                'format' => $format,
                'row_count' => $rowCount,
                'filters' => array_filter($filters, fn (mixed $v): bool => $v !== null && $v !== ''),
            ],
        );
    }
}
