<?php

namespace App\Modules\MasterDataSantri\Livewire;

use App\Modules\MasterDataSantri\Models\Guardian;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class GuardianDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'statusFilter']);
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', Guardian::class);

        $guardians = Guardian::query()
            ->with('user:id,name,username')
            ->withCount('students')
            ->when($this->search !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('full_name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('nik', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('is_active', $this->statusFilter === 'active'))
            ->orderBy('full_name')
            ->paginate(15);

        return view('modules.master-data-santri.guardians.partials.guardian-directory', [
            'guardians' => $guardians,
        ]);
    }
}
