<?php

namespace App\Modules\PpdbOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\PpdbOnline\Http\Requests\UpdatePpdbStatusRequest;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbApplicantDocument;
use App\Modules\PpdbOnline\Services\PpdbCommitteeService;
use App\Modules\PpdbOnline\Services\PpdbConversionService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Handles PPDB committee applicant inspection, private document download, selection decisions, and conversions.
 */
class PpdbApplicantAdminController extends Controller
{
    public function __construct(
        private readonly PpdbCommitteeService $committeeService,
        private readonly PrivateStorageService $privateStorage,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', PpdbApplicant::class);

        return view('modules.ppdb.admin.applicants.index');
    }

    public function show(PpdbApplicant $ppdbApplicant): View
    {
        Gate::authorize('view', $ppdbApplicant);

        $ppdbApplicant->load([
            'wave.academicYear',
            'educationUnit',
            'documents.verifier',
            'reviewer',
            'convertedStudent',
            'converter',
        ]);

        return view('modules.ppdb.admin.applicants.show', [
            'applicant' => $ppdbApplicant,
            'statuses' => PpdbApplicant::STATUS_LABELS,
            'docStatuses' => PpdbApplicantDocument::VERIFICATION_STATUSES,
        ]);
    }

    public function updateStatus(UpdatePpdbStatusRequest $request, PpdbApplicant $ppdbApplicant): RedirectResponse
    {
        $updated = $this->committeeService->updateStatus($ppdbApplicant, $request->validated(), $request->user());

        return redirect()
            ->route('ppdb.admin.applicants.show', $updated)
            ->with('status', "Status pendaftar {$updated->full_name} diperbarui ke {$updated->statusLabel()}.");
    }

    public function downloadDocument(PpdbApplicantDocument $ppdbApplicantDocument): StreamedResponse
    {
        $ppdbApplicantDocument->loadMissing('applicant');
        Gate::authorize('downloadDocument', $ppdbApplicantDocument->applicant);

        abort_unless(str_starts_with($ppdbApplicantDocument->file_path, 'ppdb/documents/'), 404);
        app(\App\Modules\SystemSettingsAudit\Services\AuditLogService::class)->record(
            'ppdb.document_downloaded',
            'ppdb',
            'Unduhan berkas PPDB diizinkan.',
            auditableType: PpdbApplicantDocument::class,
            auditableId: (string) $ppdbApplicantDocument->id,
        );

        return $this->privateStorage->streamPrivateFile(
            $ppdbApplicantDocument->file_path,
            $ppdbApplicantDocument->original_filename,
        );
    }

    public function convert(Request $request, PpdbApplicant $ppdbApplicant): RedirectResponse
    {
        Gate::authorize('convert', $ppdbApplicant);

        $student = app(PpdbConversionService::class)->convertSingle($ppdbApplicant, $request->user());

        return redirect()
            ->route('ppdb.admin.applicants.show', $ppdbApplicant)
            ->with('status', "Pendaftar berhasil dikonversi menjadi Santri {$student->full_name} (NIS: {$student->nis}).");
    }

    public function convertBatch(Request $request): RedirectResponse
    {
        Gate::authorize('convert', PpdbApplicant::class);

        $ids = $request->input('applicant_public_ids', []);
        $result = app(PpdbConversionService::class)->convertBatch(
            is_array($ids) ? $ids : [],
            $request->user(),
        );

        $msg = "{$result['converted']} pendaftar berhasil dikonversi ke Master Data Santri.";
        if ($result['failed'] !== []) {
            $msg .= ' Dilewati/gagal: '.implode('; ', $result['failed']);
        }

        return redirect()
            ->route('ppdb.admin.applicants.index')
            ->with('status', $msg);
    }
}
