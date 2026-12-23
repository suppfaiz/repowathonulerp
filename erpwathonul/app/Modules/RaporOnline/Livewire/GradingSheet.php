<?php

namespace App\Modules\RaporOnline\Livewire;

use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\RaporOnline\Models\SubjectScore;
use App\Modules\RaporOnline\Services\GradeEntryService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Assignment-scoped teacher grading workbench filtered strictly by active TeachingAssignments.
 */
class GradingSheet extends Component
{
    public ?int $selectedSemesterId = null;

    public ?string $selectedAssignmentPublicId = null;

    public function mount(?int $initialSemesterId = null, ?string $initialAssignmentPublicId = null): void
    {
        $this->selectedSemesterId = $initialSemesterId
            ?? Semester::query()->active()->value('id')
            ?? Semester::query()->latest('id')->value('id');

        $this->selectedAssignmentPublicId = $initialAssignmentPublicId;
    }

    public function updatedSelectedSemesterId(): void
    {
        $this->selectedAssignmentPublicId = null;
    }

    public function render(GradeEntryService $gradeEntryService): View
    {
        Gate::authorize('viewAny', SubjectScore::class);

        $user = auth()->user();
        $semesters = Semester::query()->with('academicYear')->orderByDesc('is_active')->orderByDesc('id')->get();
        $assignments = $user
            ? $gradeEntryService->assignmentsForUser($user, $this->selectedSemesterId)
            : collect();

        /** @var TeachingAssignment|null $activeAssignment */
        $activeAssignment = $this->selectedAssignmentPublicId
            ? $assignments->firstWhere('public_id', $this->selectedAssignmentPublicId)
            : $assignments->first();

        $scheme = null;
        $schemeError = null;
        $enrollments = collect();
        $existingScores = collect();

        if ($activeAssignment) {
            try {
                $scheme = $gradeEntryService->resolveSchemeForAssignment($activeAssignment);
            } catch (\Throwable $e) {
                $schemeError = $e->getMessage();
            }

            $enrollments = StudentEnrollment::query()
                ->with('student')
                ->where('classroom_id', $activeAssignment->classroom_id)
                ->where('academic_year_id', $activeAssignment->academic_year_id)
                ->where('status', StudentEnrollment::STATUS_ACTIVE)
                ->get()
                ->sortBy(fn (StudentEnrollment $e): string => $e->student?->full_name ?? '')
                ->values();

            /** @var Collection<int, SubjectScore> $existingScores */
            $existingScores = SubjectScore::query()
                ->with(['componentScores', 'reportCard'])
                ->where('subject_id', $activeAssignment->subject_id)
                ->where('semester_id', $activeAssignment->semester_id)
                ->whereIn('student_enrollment_id', $enrollments->pluck('id'))
                ->get()
                ->keyBy('student_enrollment_id');
        }

        return view('modules.report-cards.grading.partials.grading-sheet', [
            'semesters' => $semesters,
            'assignments' => $assignments,
            'activeAssignment' => $activeAssignment,
            'scheme' => $scheme,
            'schemeError' => $schemeError,
            'enrollments' => $enrollments,
            'existingScores' => $existingScores,
        ]);
    }
}
