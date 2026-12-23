<?php

namespace App\Modules\ManajemenAkademik\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\ManajemenAkademik\Http\Requests\StoreClassroomRequest;
use App\Modules\ManajemenAkademik\Http\Requests\UpdateClassroomRequest;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Services\ClassroomService;
use App\Modules\MasterDataPegawai\Models\Teacher;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Handles classrooms CRUD and detail views with teaching assignments, roster, and timetable.
 */
class ClassroomController extends Controller
{
    public function __construct(
        private readonly ClassroomService $classroomService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('classrooms.view');

        return view('modules.academic.classrooms.index');
    }

    public function create(): View
    {
        Gate::authorize('classrooms.manage');

        return view('modules.academic.classrooms.create', [
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'educationUnits' => EducationUnit::query()->where('is_active', true)->orderBy('level_order')->get(),
            'eligibleTeachers' => $this->eligibleTeachers(),
            'genderPolicies' => Classroom::GENDER_POLICIES,
            'defaultYearId' => AcademicYear::query()->active()->value('id'),
        ]);
    }

    public function store(StoreClassroomRequest $request): RedirectResponse
    {
        $classroom = $this->classroomService->create($request->validated(), $request->user());

        return redirect()
            ->route('academic.classrooms.show', $classroom)
            ->with('status', "Kelas {$classroom->name} berhasil dibuat.");
    }

    public function show(Classroom $classroom): View
    {
        Gate::authorize('classrooms.view');

        $classroom->load([
            'academicYear',
            'educationUnit',
            'homeroomTeacher.staffMember',
            'teachingAssignments' => fn ($q) => $q
                ->with(['semester', 'subject', 'teacher.staffMember'])
                ->orderBy('semester_id')
                ->orderBy('subject_id'),
        ]);

        $semesters = Semester::query()
            ->where('academic_year_id', $classroom->academic_year_id)
            ->orderBy('term_order')
            ->get();

        $unitSubjects = Subject::query()
            ->where('education_unit_id', $classroom->education_unit_id)
            ->where('is_active', true)
            ->orderBy('grade_level')
            ->orderBy('name')
            ->get();

        return view('modules.academic.classrooms.show', [
            'classroom' => $classroom,
            'semesters' => $semesters,
            'activeSemesterId' => $semesters->firstWhere('is_active', true)?->id ?? $semesters->first()?->id,
            'unitSubjects' => $unitSubjects,
            'eligibleTeachers' => $this->eligibleTeachers(),
        ]);
    }

    public function edit(Classroom $classroom): View
    {
        Gate::authorize('classrooms.manage');

        $classroom->load(['academicYear', 'educationUnit', 'homeroomTeacher.staffMember']);

        return view('modules.academic.classrooms.edit', [
            'classroom' => $classroom,
            'eligibleTeachers' => $this->eligibleTeachers(),
            'genderPolicies' => Classroom::GENDER_POLICIES,
        ]);
    }

    public function update(UpdateClassroomRequest $request, Classroom $classroom): RedirectResponse
    {
        $updated = $this->classroomService->update($classroom, $request->validated(), $request->user());

        return redirect()
            ->route('academic.classrooms.show', $updated)
            ->with('status', "Kelas {$updated->name} berhasil diperbarui.");
    }

    /**
     * @return Collection<int, Teacher>
     */
    private function eligibleTeachers(): Collection
    {
        return Teacher::query()
            ->with('staffMember')
            ->whereHas('staffMember', function ($query): void {
                $query->whereNull('deleted_at')
                    ->whereIn('personnel_category', ['guru_ustaz', 'guru_dan_pegawai'])
                    ->where('employment_status', '!=', 'nonaktif');
            })
            ->get()
            ->sortBy(fn (Teacher $teacher) => $teacher->staffMember?->full_name ?? '')
            ->values();
    }
}
