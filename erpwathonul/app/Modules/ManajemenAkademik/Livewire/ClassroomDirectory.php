<?php

namespace App\Modules\ManajemenAkademik\Livewire;

use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class ClassroomDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $academicYearId = '';

    public string $educationUnitId = '';

    public string $genderPolicy = '';

    public function mount(): void
    {
        $activeYearId = AcademicYear::query()->active()->value('id');
        if ($activeYearId) {
            $this->academicYearId = (string) $activeYearId;
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingAcademicYearId(): void
    {
        $this->resetPage();
    }

    public function updatingEducationUnitId(): void
    {
        $this->resetPage();
    }

    public function updatingGenderPolicy(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'educationUnitId', 'genderPolicy']);
        $this->academicYearId = (string) (AcademicYear::query()->active()->value('id') ?? '');
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('classrooms.view');

        $classrooms = Classroom::query()
            ->with(['academicYear', 'educationUnit', 'homeroomTeacher.staffMember'])
            ->withCount('activeEnrollments')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.$this->search.'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('grade_level', 'like', $term)
                        ->orWhere('room_name', 'like', $term);
                });
            })
            ->when($this->academicYearId !== '', fn ($q) => $q->where('academic_year_id', (int) $this->academicYearId))
            ->when($this->educationUnitId !== '', fn ($q) => $q->where('education_unit_id', (int) $this->educationUnitId))
            ->when($this->genderPolicy !== '', fn ($q) => $q->where('gender_policy', $this->genderPolicy))
            ->orderBy('education_unit_id')
            ->orderBy('grade_order')
            ->orderBy('name')
            ->paginate(18);

        return view('modules.academic.classrooms.partials.classroom-directory', [
            'classrooms' => $classrooms,
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('start_date')->get(),
            'educationUnits' => EducationUnit::query()->orderBy('level_order')->orderBy('name')->get(),
            'genderPolicies' => Classroom::GENDER_POLICIES,
        ]);
    }
}
