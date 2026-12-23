<?php

namespace App\Modules\MasterDataSantri\Livewire;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Policies\StudentPolicy;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class StudentDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $unitFilter = '';

    public string $genderFilter = '';

    public string $entryYearFilter = '';

    public string $statusFilter = '';

    public string $archivedFilter = 'active';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingUnitFilter(): void
    {
        $this->resetPage();
    }

    public function updatingGenderFilter(): void
    {
        $this->resetPage();
    }

    public function updatingEntryYearFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingArchivedFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'unitFilter', 'genderFilter', 'entryYearFilter', 'statusFilter']);
        $this->archivedFilter = 'active';
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Student::class);

        $user = Auth::user();
        $policy = app(StudentPolicy::class);
        $hasBroadAccess = $user !== null && $policy->hasBroadAccess($user);

        $query = Student::query()
            ->with([
                'educationUnit:id,code,name',
                'guardians:id,public_id,full_name,phone',
            ]);

        if (! $hasBroadAccess && $user !== null) {
            $query->where(function ($scope) use ($user): void {
                $scope->where('user_id', $user->id)
                    ->orWhereHas('guardians', fn ($g) => $g->where('user_id', $user->id));
            });
        } elseif ($this->archivedFilter === 'archived' && $user?->can('students.archive')) {
            $query->onlyTrashed();
        }

        $students = $query
            ->when($this->search !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('nis', 'like', $term)
                        ->orWhere('nisn', 'like', $term);
                });
            })
            ->when($this->unitFilter !== '', fn ($q) => $q->where('education_unit_id', (int) $this->unitFilter))
            ->when($this->genderFilter !== '', fn ($q) => $q->where('gender', $this->genderFilter))
            ->when($this->entryYearFilter !== '', fn ($q) => $q->where('entry_year', (int) $this->entryYearFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->orderBy('full_name')
            ->paginate(15);

        $units = EducationUnit::query()->active()->get(['id', 'code', 'name']);

        return view('modules.master-data-santri.students.partials.student-directory', [
            'students' => $students,
            'units' => $units,
            'hasBroadAccess' => $hasBroadAccess,
        ]);
    }
}
