<?php

namespace App\Modules\CoreSystem\Livewire;

use App\Modules\CoreSystem\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class RoleTable extends Component
{
    public string $search = '';

    public function render(): View
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()
            ->withCount(['users', 'permissions'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('slug', 'like', $term)
                        ->orWhere('description', 'like', $term);
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('modules.core-system.roles.partials.role-table', [
            'roles' => $roles,
        ]);
    }
}
