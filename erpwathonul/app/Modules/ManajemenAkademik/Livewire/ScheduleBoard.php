<?php

namespace App\Modules\ManajemenAkademik\Livewire;

use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\ScheduleSlot;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\MasterDataPegawai\Models\Teacher;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ScheduleBoard extends Component
{
    public string $semesterId = '';

    public string $classroomId = '';

    public string $teacherId = '';

    public function mount(?int $initialSemesterId = null, ?int $initialClassroomId = null, ?int $initialTeacherId = null): void
    {
        $this->semesterId = (string) ($initialSemesterId ?? Semester::query()->active()->value('id') ?? Semester::query()->value('id') ?? '');
        $this->classroomId = (string) ($initialClassroomId ?? '');
        $this->teacherId = (string) ($initialTeacherId ?? '');
    }

    public function render(): View
    {
        Gate::authorize('schedules.view');

        $semesters = Semester::query()->with('academicYear')->orderByDesc('is_active')->orderByDesc('id')->get();
        $activeSemesterId = $this->semesterId !== '' ? (int) $this->semesterId : ($semesters->first()?->id ?? 0);

        $slots = ScheduleSlot::query()
            ->with(['classroom.educationUnit', 'subject', 'teacher.staffMember'])
            ->when($activeSemesterId > 0, fn ($q) => $q->where('semester_id', $activeSemesterId))
            ->when($this->classroomId !== '', fn ($q) => $q->where('classroom_id', (int) $this->classroomId))
            ->when($this->teacherId !== '', fn ($q) => $q->where('teacher_id', (int) $this->teacherId))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $assignments = TeachingAssignment::query()
            ->with(['classroom.educationUnit', 'subject', 'teacher.staffMember'])
            ->where('is_active', true)
            ->when($activeSemesterId > 0, fn ($q) => $q->where('semester_id', $activeSemesterId))
            ->when($this->classroomId !== '', fn ($q) => $q->where('classroom_id', (int) $this->classroomId))
            ->orderBy('classroom_id')
            ->orderBy('subject_id')
            ->get();

        return view('modules.academic.schedules.partials.schedule-board', [
            'semesters' => $semesters,
            'activeSemesterId' => $activeSemesterId,
            'classrooms' => Classroom::query()->with('educationUnit')->where('is_active', true)->orderBy('education_unit_id')->orderBy('grade_order')->orderBy('name')->get(),
            'teachers' => Teacher::query()->with('staffMember')->whereHas('staffMember', fn ($q) => $q->where('employment_status', '!=', 'nonaktif'))->get(),
            'assignments' => $assignments,
            'slotsByDay' => $slots,
            'days' => ScheduleSlot::DAYS_OF_WEEK,
        ]);
    }
}
