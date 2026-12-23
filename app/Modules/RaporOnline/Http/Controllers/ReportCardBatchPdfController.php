<?php

namespace App\Modules\RaporOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\RaporOnline\Http\Requests\StartPdfBatchRequest;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\ReportCardPdfBatch;
use App\Modules\RaporOnline\Services\ReportCardPdfBatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Manages cPanel-safe chunked classroom PDF batch exports and private archive downloads.
 */
class ReportCardBatchPdfController extends Controller
{
    public function __construct(
        private readonly ReportCardPdfBatchService $batchService,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorizeStaffExport($request);

        return view('modules.report-cards.batches.index');
    }

    public function start(StartPdfBatchRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $classroom = Classroom::query()->findOrFail((int) $validated['classroom_id']);
        $semester = Semester::query()->findOrFail((int) $validated['semester_id']);
        $chunkSize = (int) ($validated['chunk_size'] ?? 5);

        $batch = $this->batchService->startBatch($classroom, $semester, $chunkSize, $request->user());

        return redirect()
            ->route('report-cards.batches.index')
            ->with('status', "Batch ekspor PDF {$classroom->name} dimulai ({$batch->total_count} rapor).");
    }

    public function processChunk(Request $request, ReportCardPdfBatch $pdfBatch): RedirectResponse
    {
        $this->authorizeStaffExport($request, $pdfBatch->classroom);

        $updated = $this->batchService->processNextChunk($pdfBatch, $request->user());

        return redirect()
            ->route('report-cards.batches.index')
            ->with('status', "Progres batch: {$updated->processed_count}/{$updated->total_count} selesai.");
    }

    public function download(Request $request, ReportCardPdfBatch $pdfBatch): BinaryFileResponse
    {
        $this->authorizeStaffExport($request, $pdfBatch->classroom);

        return $this->batchService->downloadArchive($pdfBatch, $request->user());
    }

    private function authorizeStaffExport(Request $request, ?Classroom $classroom = null): void
    {
        $user = $request->user();
        abort_unless($user && $user->can('report-cards.export'), 403);

        $isAdmin = $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik', 'pengasuh', 'kepala-sekolah']);
        abort_if(($user->hasRole('santri') || $user->hasRole('wali-santri')) && ! $isAdmin && ! $user->hasRole('wali-kelas'), 403);

        if ($classroom && $user->hasRole('wali-kelas') && ! $isAdmin) {
            Gate::authorize('verifyClassroom', [ReportCard::class, $classroom]);
        }
    }
}
