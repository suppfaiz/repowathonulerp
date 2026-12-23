<?php

namespace App\Modules\MasterDataPegawai\Livewire;

use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class StaffDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $personnelCategoryFilter = '';

    public string $employmentStatusFilter = '';

    public string $unitFilter = '';

    public string $archivedFilter = 'active';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingPersonnelCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingEmploymentStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingUnitFilter(): void
    {
        $this->resetPage();
    }

    public function updatingArchivedFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'personnelCategoryFilter', 'employmentStatusFilter', 'unitFilter']);
        $this->archivedFilter = 'active';
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', StaffMember::class);

        $user = Auth::user();

        $query = StaffMember::query()
            ->with([
                'teacher.primaryEducationUnit:id,code,name',
                'employee:id,staff_member_id,department,position_title',
                'user:id,username,email',
            ]);

        if ($this->archivedFilter === 'archived' && ($user?->can('staff.manage') ?? false)) {
            $query->onlyTrashed();
        }

        $staffMembers = $query
            ->when($this->search !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('employee_number', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhereHas('teacher', fn ($t) => $t->where('nuptk', 'like', $term)->orWhere('teaching_specialty', 'like', $term))
                        ->orWhereHas('employee', fn ($e) => $e->where('department', 'like', $term)->orWhere('position_title', 'like', $term));
                });
            })
            ->when($this->personnelCategoryFilter !== '', fn ($q) => $q->where('personnel_category', $this->personnelCategoryFilter))
            ->when($this->employmentStatusFilter !== '', fn ($q) => $q->where('employment_status', $this->employmentStatusFilter))
            ->when($this->unitFilter !== '', function ($q): void {
                $q->whereHas('teacher', fn ($t) => $t->where('primary_education_unit_id', (int) $this->unitFilter));
            })
            ->orderBy('full_name')
            ->paginate(20);

        return view('modules.master-data-pegawai.staff.partials.staff-directory', [
            'staffMembers' => $staffMembers,
            'units' => EducationUnit::query()->orderBy('level_order')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }
}
