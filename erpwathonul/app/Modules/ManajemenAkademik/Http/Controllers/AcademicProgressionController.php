<?php

namespace App\Modules\ManajemenAkademik\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Http\Requests\ProcessGraduationRequest;
use App\Modules\ManajemenAkademik\Http\Requests\ProcessPromotionRequest;
use App\Modules\ManajemenAkademik\Models\AcademicProgressionBatch;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Services\AcademicProgressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Handles mass classroom promotion, retention, and graduation batch workflows.
 */
class AcademicProgressionController extends Controller
{
    public function __construct(
        private readonly AcademicProgressionService $progressionService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('progression.manage');

        $classrooms = Classroom::query()
            ->with(['academicYear', 'educationUnit'])
            ->withCount('activeEnrollments')
            ->orderByDesc('academic_year_id')
            ->orderBy('education_unit_id')
            ->orderBy('grade_order')
            ->orderBy('name')
            ->get();

        $selectedSourceId = $request->integer('source_classroom_id');
        $selectedSource = $selectedSourceId > 0
            ? $classrooms->firstWhere('id', $selectedSourceId)
            : $classrooms->firstWhere('active_enrollments_count', '>', 0);

        $activeEnrollments = $selectedSource
            ? StudentEnrollment::query()
                ->with('student')
                ->where('classroom_id', $selectedSource->id)
                ->active()
                ->orderBy('id')
                ->get()
            : collect();

        $targetClassrooms = $selectedSource
            ? $classrooms
                ->where('education_unit_id', $selectedSource->education_unit_id)
                ->where('academic_year_id', '!=', $selectedSource->academic_year_id)
                ->where('is_active', true)
                ->values()
            : collect();

        $recentBatches = AcademicProgressionBatch::query()
            ->with(['sourceAcademicYear', 'targetAcademicYear', 'educationUnit', 'sourceClassroom', 'targetClassroom', 'executor'])
            ->latest('executed_at')
            ->limit(15)
            ->get();

        return view('modules.academic.progression.index', [
            'classrooms' => $classrooms,
            'selectedSource' => $selectedSource,
            'activeEnrollments' => $activeEnrollments,
            'targetClassrooms' => $targetClassrooms,
            'recentBatches' => $recentBatches,
        ]);
    }

    public function promote(ProcessPromotionRequest $request): RedirectResponse
    {
        $batch = $this->progressionService->promote($request->validated(), $request->user());

        return redirect()
            ->route('academic.progression.index', ['source_classroom_id' => $batch->source_classroom_id])
            ->with('status', "Kenaikan kelas batch berhasil diproses ({$batch->promoted_count} naik kelas, {$batch->retained_count} tinggal kelas).");
    }

    public function graduate(ProcessGraduationRequest $request): RedirectResponse
    {
        $batch = $this->progressionService->graduate($request->validated(), $request->user());

        return redirect()
            ->route('academic.progression.index', ['source_classroom_id' => $batch->source_classroom_id])
            ->with('status', "Kelulusan massal berhasil diproses untuk {$batch->graduated_count} santri.");
    }
}
