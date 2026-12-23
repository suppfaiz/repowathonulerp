<?php

namespace App\Modules\CoreSystem\Livewire;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class UserDirectory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $roleFilter = '';

    public string $statusFilter = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'roleFilter', 'statusFilter']);
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->with('roles:id,slug,name,is_super_admin')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('username', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($this->roleFilter !== '', function ($query): void {
                $query->whereHas('roles', fn ($q) => $q->where('slug', $this->roleFilter));
            })
            ->when($this->statusFilter === 'archived', fn ($query) => $query->onlyTrashed())
            ->when(in_array($this->statusFilter, ['active', 'inactive'], true), function ($query): void {
                $query->where('is_active', $this->statusFilter === 'active');
            })
            ->orderByDesc('id')
            ->paginate(15);

        $roles = Role::query()->orderBy('sort_order')->get(['id', 'slug', 'name']);

        return view('modules.core-system.users.partials.user-directory', [
            'users' => $users,
            'roles' => $roles,
        ]);
    }
}
