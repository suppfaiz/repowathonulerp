<?php

namespace App\Modules\ManajemenAkademik\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Http\Requests\StoreStudentEnrollmentRequest;
use App\Modules\ManajemenAkademik\Http\Requests\TransferStudentEnrollmentRequest;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Services\StudentPlacementService;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Handles student classroom placements, intra-year transfers, and self-scoped academic portals.
 */
class StudentEnrollmentController extends Controller
{
    public function __construct(
        private readonly StudentPlacementService $placementService,
    ) {
    }

    public function store(StoreStudentEnrollmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /** @var Classroom $classroom */
        $classroom = Classroom::query()->findOrFail((int) $validated['classroom_id']);
        /** @var Student $student */
        $student = Student::query()->findOrFail((int) $validated['student_id']);

        $this->placementService->place($classroom, $student, $validated, $request->user());

        return redirect()
            ->route('academic.classrooms.show', $classroom)
            ->with('status', "Santri {$student->full_name} berhasil ditempatkan di {$classroom->name}.");
    }

    public function transfer(
        TransferStudentEnrollmentRequest $request,
        StudentEnrollment $studentEnrollment
    ): RedirectResponse {
        $validated = $request->validated();

        /** @var Classroom $targetClassroom */
        $targetClassroom = Classroom::query()->findOrFail((int) $validated['target_classroom_id']);
        $newEnrollment = $this->placementService->transfer(
            $studentEnrollment,
            $targetClassroom,
            $validated,
            $request->user(),
        );

        return redirect()
            ->route('academic.classrooms.show', $targetClassroom)
            ->with('status', "Santri {$newEnrollment->student?->full_name} berhasil dipindahkan ke {$targetClassroom->name}.");
    }

    public function myAcademic(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->canAny(['portal.enrollments.view', 'portal.schedules.view']), 403);

        $studentsQuery = Student::query()->forPortalUser($user)
            ->with([
                'educationUnit',
                'enrollments' => fn ($q) => $q
                    ->when(! $user->can('portal.enrollments.view'), fn ($q) => $q->active())
                    ->with(['academicYear', 'educationUnit', 'classroom.homeroomTeacher.staffMember'])
                    ->orderByDesc('status')->orderByDesc('started_at')->orderByDesc('id'),
            ]);

        $students = $studentsQuery->orderBy('full_name')->get();
        $activeSemester = Semester::query()->active()->first();

        $schedulesByClassroom = collect();
        if ($user->can('portal.schedules.view') && class_exists(ScheduleSlot::class) && $activeSemester) {
            $activeClassroomIds = $students
                ->flatMap(fn (Student $student) => $student->enrollments->where('status', StudentEnrollment::STATUS_ACTIVE)->pluck('classroom_id'))
                ->unique()
                ->values();

            if ($activeClassroomIds->isNotEmpty()) {
                $schedulesByClassroom = ScheduleSlot::query()
                    ->with(['subject', 'teacher.staffMember'])
                    ->where('semester_id', $activeSemester->id)
                    ->whereIn('classroom_id', $activeClassroomIds)
                    ->orderBy('day_of_week')
                    ->orderBy('start_time')
                    ->get()
                    ->groupBy('classroom_id');
            }
        }

        return view('modules.academic.my-academic', [
            'students' => $students,
            'activeSemester' => $activeSemester,
            'schedulesByClassroom' => $schedulesByClassroom,
        ]);
    }
}
