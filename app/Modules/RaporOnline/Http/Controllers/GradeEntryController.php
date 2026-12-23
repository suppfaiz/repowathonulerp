<?php

namespace App\Modules\RaporOnline\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\RaporOnline\Http\Requests\SaveSubjectScoresRequest;
use App\Modules\RaporOnline\Models\SubjectScore;
use App\Modules\RaporOnline\Services\GradeEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Handles assignment-scoped teacher subject grade input and submission.
 */
class GradeEntryController extends Controller
{
    public function __construct(
        private readonly GradeEntryService $gradeEntryService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SubjectScore::class);

        return view('modules.report-cards.grading.index', [
            'initialSemesterId' => $request->integer('semester_id') ?: null,
            'initialAssignmentPublicId' => $request->string('assignment')->toString() ?: null,
        ]);
    }

    public function save(SaveSubjectScoresRequest $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        $validated = $request->validated();
        $submit = $request->boolean('submit_now');

        $saved = $this->gradeEntryService->saveAssignmentScores(
            assignment: $teachingAssignment,
            rows: $validated['rows'],
            actor: $request->user(),
            submit: $submit,
            expectedUpdatedAt: $validated['expected_updated_at'] ?? null,
        );

        $actionLabel = $submit ? 'disimpan dan diajukan' : 'disimpan';

        return redirect()
            ->route('report-cards.grading.index', [
                'semester_id' => $teachingAssignment->semester_id,
                'assignment' => $teachingAssignment->public_id,
            ])
            ->with('status', "{$saved->count()} nilai mata pelajaran berhasil {$actionLabel}.");
    }

    public function submit(Request $request, TeachingAssignment $teachingAssignment): RedirectResponse
    {
        Gate::authorize('enterForAssignment', [SubjectScore::class, $teachingAssignment]);

        $count = $this->gradeEntryService->submitAssignmentScores($teachingAssignment, $request->user());

        return redirect()
            ->route('report-cards.grading.index', [
                'semester_id' => $teachingAssignment->semester_id,
                'assignment' => $teachingAssignment->public_id,
            ])
            ->with('status', "{$count} nilai mata pelajaran berhasil diajukan ke Wali Kelas.");
    }
}
