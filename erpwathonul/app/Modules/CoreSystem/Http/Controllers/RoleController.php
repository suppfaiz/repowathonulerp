<?php

namespace App\Modules\CoreSystem\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Http\Requests\Role\UpdateRolePermissionsRequest;
use App\Modules\CoreSystem\Models\Permission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\AccessControlService;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(
        private readonly AccessControlService $accessControlService,
        private readonly AuditLogService $audit,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Role::class);

        return view('modules.core-system.roles.index');
    }

    public function create(): View
    {
        Gate::authorize('create', Role::class);

        return $this->form(new Role(['is_system' => false]));
    }

    public function store(UpdateRolePermissionsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $role = Role::create($request->safe()->only(['name', 'slug', 'description']) + [
                'is_system' => false,
                'is_super_admin' => false,
            ]);
            $this->audit->record('role.created', 'rbac', "Membuat peran {$role->name}", $request->user(), Role::class, (string) $role->id);
            $this->accessControlService->updateRolePermissions($role, (array) $request->validated('permissions'), $request->user());
        });

        return redirect()->route('system.roles.index')->with('success', 'Peran baru berhasil dibuat.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('delete', $role);
        DB::transaction(function () use ($role): void {
            $locked = Role::query()->lockForUpdate()->findOrFail($role->id);
            if ($locked->users()->withTrashed()->exists()) {
                throw ValidationException::withMessages(['role' => 'Peran masih digunakan. Alihkan peran semua pengguna termasuk akun di arsip terlebih dahulu.']);
            }

            $this->audit->record('role.deleted', 'rbac', "Menghapus peran {$locked->name}", auth()->user(), Role::class, (string) $locked->id);
            $locked->delete();
        });

        return redirect()->route('system.roles.index')->with('success', 'Peran berhasil dihapus.');
    }

    public function edit(Role $role): View
    {
        Gate::authorize('update', $role);

        return $this->form($role);
    }

    private function form(Role $role): View
    {
        $permissionsByModule = Permission::query()
            ->when($role->isPortalRole(), fn ($query) => $query->whereIn('slug', Role::PORTAL_PERMISSIONS))
            ->when(! $role->isPortalRole(), fn ($query) => $query->where('slug', 'not like', 'portal.%'))
            ->orderBy('module')
            ->orderBy('slug')
            ->get()
            ->groupBy('module');

        $assignedIds = $role->exists
            ? $role->permissions()->pluck('permissions.id')->all()
            : Permission::where('slug', 'dashboard.view')->pluck('id')->all();

        return view('modules.core-system.roles.edit', [
            'role' => $role,
            'permissionsByModule' => $permissionsByModule,
            'assignedIds' => $assignedIds,
        ]);
    }

    public function update(UpdateRolePermissionsRequest $request, Role $role): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $permissionIds = array_map('intval', (array) $request->validated('permissions', []));

        DB::transaction(function () use ($role, $request, $permissionIds, $actor): void {
            if (! $role->is_system) {
                $role->update($request->safe()->only(['name', 'description']));
            }
            $this->accessControlService->updateRolePermissions($role, $permissionIds, $actor);
        });

        return redirect()->route('system.roles.index')
            ->with('success', "Hak akses untuk peran {$role->name} berhasil diperbarui.");
    }
}
