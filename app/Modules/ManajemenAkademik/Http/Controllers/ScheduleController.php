<?php

namespace App\Modules\ManajemenAkademik\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Http\Requests\StoreScheduleSlotRequest;
use App\Modules\ManajemenAkademik\Http\Requests\UpdateScheduleSlotRequest;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Services\SchedulePdfService;
use App\Modules\ManajemenAkademik\Services\ScheduleService;
use App\Modules\MasterDataPegawai\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Handles weekly timetable schedule management and DomPDF timetable export.
 */
class ScheduleController extends Controller
{
    public function __construct(
        private readonly ScheduleService $scheduleService,
        private readonly SchedulePdfService $schedulePdfService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('schedules.view');

        return view('modules.academic.schedules.index', [
            'initialSemesterId' => $request->integer('semester_id') ?: null,
            'initialClassroomId' => $request->integer('classroom_id') ?: null,
            'initialTeacherId' => $request->integer('teacher_id') ?: null,
        ]);
    }

    public function store(StoreScheduleSlotRequest $request): RedirectResponse
    {
        $slot = $this->scheduleService->create($request->validated(), $request->user());

        return redirect()
            ->route('academic.schedules.index', [
                'semester_id' => $slot->semester_id,
                'classroom_id' => $slot->classroom_id,
            ])
            ->with('status', 'Slot jadwal pelajaran berhasil ditambahkan.');
    }

    public function update(UpdateScheduleSlotRequest $request, ScheduleSlot $scheduleSlot): RedirectResponse
    {
        $updated = $this->scheduleService->update($scheduleSlot, $request->validated(), $request->user());

        return redirect()
            ->route('academic.schedules.index', [
                'semester_id' => $updated->semester_id,
                'classroom_id' => $updated->classroom_id,
            ])
            ->with('status', 'Slot jadwal pelajaran berhasil diperbarui.');
    }

    public function destroy(ScheduleSlot $scheduleSlot): RedirectResponse
    {
        Gate::authorize('schedules.manage');

        $semesterId = $scheduleSlot->semester_id;
        $classroomId = $scheduleSlot->classroom_id;

        $this->scheduleService->delete($scheduleSlot, request()->user());

        return redirect()
            ->route('academic.schedules.index', [
                'semester_id' => $semesterId,
                'classroom_id' => $classroomId,
            ])
            ->with('status', 'Slot jadwal pelajaran berhasil dihapus.');
    }

    public function pdf(Request $request): Response
    {
        $user = $request->user();
        $portal = ! $user->can('schedules.export');
        if ($portal) {
            Gate::authorize('portal.schedules.export');
            Gate::authorize('portal.schedules.view');
            abort_if($request->integer('teacher_id') || ! $request->integer('classroom_id'), 403);
        }
        $semesterId = $request->integer('semester_id');
        $semester = $semesterId > 0
            ? Semester::query()->findOrFail($semesterId)
            : (Semester::query()->active()->first() ?? Semester::query()->latest('id')->firstOrFail());

        $classroomId = $request->integer('classroom_id');
        $classroom = $classroomId > 0 ? Classroom::query()->findOrFail($classroomId) : null;

        $teacherId = $request->integer('teacher_id');
        $teacher = $teacherId > 0 ? Teacher::query()->findOrFail($teacherId) : null;

        if ($portal) {
            $allowed = StudentEnrollment::query()->active()
                ->where('classroom_id', $classroom->id)
                ->where('academic_year_id', $semester->academic_year_id)
                ->whereHas('student', fn ($q) => $q->forPortalUser($user))
                ->exists();
            abort_unless($allowed, 403);
        }

        return $this->schedulePdfService->generateTimetable($semester, $classroom, $teacher, $user);
    }
}
