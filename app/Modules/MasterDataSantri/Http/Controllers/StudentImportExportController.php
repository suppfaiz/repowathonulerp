<?php

namespace App\Modules\MasterDataSantri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterDataSantri\Http\Requests\Student\ImportStudentsRequest;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Services\StudentBiodataPdfService;
use App\Modules\MasterDataSantri\Services\StudentExportService;
use App\Modules\MasterDataSantri\Services\StudentImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class StudentImportExportController extends Controller
{
    public function __construct(
        private readonly StudentImportService $importService,
        private readonly StudentExportService $exportService,
        private readonly StudentBiodataPdfService $biodataPdfService,
    ) {
    }

    public function showImportForm(): View
    {
        Gate::authorize('import', Student::class);

        return view('modules.master-data-santri.students.import', [
            'headers' => StudentImportService::TEMPLATE_HEADERS,
            'activeUnits' => EducationUnit::query()->where('is_active', true)->orderBy('level_order')->get(['code', 'name']),
        ]);
    }

    public function downloadTemplate(Request $request): BinaryFileResponse
    {
        Gate::authorize('import', Student::class);

        return $this->importService->downloadTemplate((string) $request->query('format', 'xlsx'));
    }

    public function import(ImportStudentsRequest $request): RedirectResponse
    {
        $result = $this->importService->import(
            $request->file('spreadsheet'),
            $request->user(),
        );

        if (! $result['ok']) {
            return redirect()
                ->route('master-data.students.import.form')
                ->with('import_errors', $result['errors'])
                ->withErrors(['spreadsheet' => 'Impor dibatalkan karena ditemukan kesalahan validasi pada berkas.']);
        }

        return redirect()
            ->route('master-data.students.import.form')
            ->with('status', "Berhasil mengimpor {$result['created_students']} santri dan menautkan {$result['linked_guardians']} relasi wali secara atomik.");
    }

    public function export(Request $request): Response
    {
        Gate::authorize('export', Student::class);

        return $this->exportService->export(
            (string) $request->query('format', 'xlsx'),
            $request->only(['search', 'unit_id', 'gender', 'entry_year', 'status', 'archived']),
            $request->user(),
        );
    }

    public function biodataPdf(Request $request, Student $student): Response
    {
        Gate::authorize('exportBiodata', $student);

        return $this->biodataPdfService->generate($student, $request->user());
    }
}
