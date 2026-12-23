<?php

namespace App\Modules\RaporOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\RaporOnline\Http\Requests\ReviseReportCardRequest;
use App\Modules\RaporOnline\Http\Requests\UpdateHomeroomReportCardRequest;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Services\ReportCardPdfService;
use App\Modules\RaporOnline\Services\ReportCardRevisionService;
use App\Modules\RaporOnline\Services\ReportCardWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Orchestrates report card directory views, single/classroom workflow transitions, revisions, and PDF downloads.
 */
class ReportCardWorkflowController extends Controller
{
    public function __construct(
        private readonly ReportCardWorkflowService $workflowService,
        private readonly ReportCardRevisionService $revisionService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ReportCard::class);

        return view('modules.report-cards.index', [
            'initialSemesterId' => $request->integer('semester_id') ?: null,
            'initialClassroomId' => $request->integer('classroom_id') ?: null,
        ]);
    }

    public function show(ReportCard $reportCard): View
    {
        Gate::authorize('viewAny', ReportCard::class);
        Gate::authorize('view', $reportCard);

        $reportCard->load([
            'student',
            'classroom.homeroomTeacher.staffMember',
            'educationUnit',
            'academicYear',
            'semester',
            'subjectScores.subject',
            'subjectScores.teacher.staffMember',
            'subjectScores.componentScores.assessmentComponent',
            'revisions.reviser',
            'verifier',
            'approver',
            'finalizer',
            'publisher',
        ]);

        return view('modules.report-cards.show', [
            'reportCard' => $reportCard,
            'completeness' => $this->workflowService->getSubjectCompleteness($reportCard),
            'conductGrades' => ReportCard::CONDUCT_GRADES,
        ]);
    }

    public function updateHomeroom(UpdateHomeroomReportCardRequest $request, ReportCard $reportCard): RedirectResponse
    {
        $this->workflowService->updateHomeroomSummary($reportCard, $request->validated(), $request->user());

        return redirect()
            ->route('report-cards.show', $reportCard)
            ->with('status', 'Data kehadiran, sikap, dan catatan wali kelas berhasil diperbarui.');
    }

    public function verify(Request $request, ReportCard $reportCard): RedirectResponse
    {
        Gate::authorize('verify', $reportCard);

        $this->workflowService->verify(
            $reportCard,
            $request->user(),
            $request->input('expected_updated_at')
        );

        return redirect()
            ->route('report-cards.show', $reportCard)
            ->with('status', 'Rapor berhasil diverifikasi Wali Kelas dan siap ditinjau pimpinan.');
    }

    public function returnDraft(Request $request, ReportCard $reportCard): RedirectResponse
    {
        Gate::authorize('returnToDraft', $reportCard);

        $this->workflowService->returnToDraft(
            $reportCard,
            $request->user(),
            $request->input('expected_updated_at')
        );

        return redirect()
            ->route('report-cards.show', $reportCard)
            ->with('status', 'Rapor dikembalikan ke status Draft Nilai agar guru/wali kelas dapat melengkapi nilai.');
    }

    public function approve(Request $request, ReportCard $reportCard): RedirectResponse
    {
        Gate::authorize('approve', $reportCard);

        $this->workflowService->approve(
            $reportCard,
            $request->user(),
            $request->input('expected_updated_at')
        );

        return redirect()
            ->route('report-cards.show', $reportCard)
            ->with('status', 'Rapor berhasil disetujui Kepala Sekolah / Pengasuh.');
    }

    public function finalize(Request $request, ReportCard $reportCard): RedirectResponse
    {
        Gate::authorize('finalize', $reportCard);

        $finalized = $this->workflowService->finalize(
            $reportCard,
            $request->user(),
            $request->input('expected_updated_at')
        );

        return redirect()
            ->route('report-cards.show', $finalized)
            ->with('status', "Rapor resmi difinalisasi dan dikunci ({$finalized->document_number}).");
    }

    public function publish(Request $request, ReportCard $reportCard): RedirectResponse
    {
        Gate::authorize('publish', $reportCard);

        $this->workflowService->publish(
            $reportCard,
            $request->user(),
            $request->input('expected_updated_at')
        );

        return redirect()
            ->route('report-cards.show', $reportCard)
            ->with('status', 'Rapor berhasil dipublikasikan ke Portal Santri & Wali Santri.');
    }

    public function revise(ReviseReportCardRequest $request, ReportCard $reportCard): RedirectResponse
    {
        $revision = $this->revisionService->revise($reportCard, $request->validated(), $request->user());

        return redirect()
            ->route('report-cards.show', $reportCard)
            ->with('status', "Revisi resmi #{$revision->revision_number} ({$revision->field_label}) berhasil dicatat.");
    }

    public function verifyClassroom(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('verifyClassroom', [ReportCard::class, $classroom]);

        $semester = Semester::query()->findOrFail($request->integer('semester_id'));
        $count = $this->workflowService->bulkTransitionClassroom($classroom, $semester, 'verify', $request->user());

        return redirect()
            ->route('report-cards.index', ['semester_id' => $semester->id, 'classroom_id' => $classroom->id])
            ->with('status', "{$count} rapor kelas {$classroom->name} berhasil diverifikasi Wali Kelas.");
    }

    public function approveClassroom(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('approve', ReportCard::class);

        $semester = Semester::query()->findOrFail($request->integer('semester_id'));
        $count = $this->workflowService->bulkTransitionClassroom($classroom, $semester, 'approve', $request->user());

        return redirect()
            ->route('report-cards.index', ['semester_id' => $semester->id, 'classroom_id' => $classroom->id])
            ->with('status', "{$count} rapor kelas {$classroom->name} berhasil disetujui pimpinan.");
    }

    public function finalizeClassroom(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('finalize', ReportCard::class);

        $semester = Semester::query()->findOrFail($request->integer('semester_id'));
        $count = $this->workflowService->bulkTransitionClassroom($classroom, $semester, 'finalize', $request->user());

        return redirect()
            ->route('report-cards.index', ['semester_id' => $semester->id, 'classroom_id' => $classroom->id])
            ->with('status', "{$count} rapor kelas {$classroom->name} berhasil difinalisasi dan dikunci.");
    }

    public function publishClassroom(Request $request, Classroom $classroom): RedirectResponse
    {
        Gate::authorize('publish', ReportCard::class);

        $semester = Semester::query()->findOrFail($request->integer('semester_id'));
        $count = $this->workflowService->bulkTransitionClassroom($classroom, $semester, 'publish', $request->user());

        return redirect()
            ->route('report-cards.index', ['semester_id' => $semester->id, 'classroom_id' => $classroom->id])
            ->with('status', "{$count} rapor kelas {$classroom->name} resmi dipublikasikan ke Portal Wali Santri.");
    }

    public function pdf(Request $request, ReportCard $reportCard): Response
    {
        Gate::authorize('exportPdf', $reportCard);

        return app(ReportCardPdfService::class)->streamSingle($reportCard, $request->user());
    }
}
