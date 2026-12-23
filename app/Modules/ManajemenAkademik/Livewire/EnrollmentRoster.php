<?php

namespace App\Modules\ManajemenAkademik\Livewire;

use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class EnrollmentRoster extends Component
{
    public Classroom $classroom;

    public string $search = '';

    public function mount(Classroom $classroom): void
    {
        $this->classroom = $classroom;
    }

    public function render(): View
    {
        Gate::authorize('enrollments.view');

        $activeEnrollments = StudentEnrollment::query()
            ->with(['student'])
            ->where('classroom_id', $this->classroom->id)
            ->active()
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->whereHas('student', function ($sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('nis', 'like', $term);
                });
            })
            ->orderBy('started_at')
            ->orderBy('id')
            ->get();

        $placedStudentIds = StudentEnrollment::query()
            ->where('academic_year_id', $this->classroom->academic_year_id)
            ->where('education_unit_id', $this->classroom->education_unit_id)
            ->active()
            ->pluck('student_id');

        $eligibleStudents = Student::query()
            ->where('status', 'aktif')
            ->when($this->classroom->gender_policy === 'putra', fn ($q) => $q->where('gender', 'L'))
            ->when($this->classroom->gender_policy === 'putri', fn ($q) => $q->where('gender', 'P'))
            ->whereNotIn('id', $placedStudentIds)
            ->orderBy('full_name')
            ->limit(150)
            ->get(['id', 'nis', 'full_name', 'gender']);

        $transferTargets = Classroom::query()
            ->where('academic_year_id', $this->classroom->academic_year_id)
            ->where('education_unit_id', $this->classroom->education_unit_id)
            ->where('id', '!=', $this->classroom->id)
            ->where('is_active', true)
            ->orderBy('grade_order')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'capacity']);

        return view('modules.academic.classrooms.partials.enrollment-roster', [
            'activeEnrollments' => $activeEnrollments,
            'eligibleStudents' => $eligibleStudents,
            'transferTargets' => $transferTargets,
        ]);
    }
}
