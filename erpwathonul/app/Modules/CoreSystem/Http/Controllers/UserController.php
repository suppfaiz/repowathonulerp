<?php

namespace App\Modules\CoreSystem\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Http\Requests\User\StoreUserRequest;
use App\Modules\CoreSystem\Http\Requests\User\UpdateUserRequest;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\CoreSystem\Services\UserManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use RuntimeException;

class UserController extends Controller
{
    public function __construct(
        private readonly UserManagementService $userManagementService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('modules.core-system.users.index');
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', User::class);

        /** @var User $actor */
        $actor = $request->user();

        return view('modules.core-system.users.create', [
            'roles' => $this->assignableRolesFor($actor),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->userManagementService->create($request->validated(), $actor);

        return redirect()->route('system.users.index')
            ->with('success', 'Akun pengguna baru berhasil dibuat.');
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();
        $user->load('roles');

        return view('modules.core-system.users.edit', [
            'targetUser' => $user,
            'roles' => $this->assignableRolesFor($actor),
            'assignedRoleIds' => $user->roles->pluck('id')->all(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $this->userManagementService->update($user, $request->validated(), $actor);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('system.users.index')
            ->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $this->userManagementService->toggleActiveStatus($user, $actor);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $label = $updated->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Akun {$updated->username} berhasil {$label}.");
    }

    public function archive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('archive', $user);
        $this->userManagementService->setArchived($user, $request->user(), true);

        return back()->with('success', "Akun {$user->username} dipindahkan ke arsip.");
    }

    public function restore(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->trashed(), 404);
        Gate::authorize('archive', $user);
        $this->userManagementService->setArchived($user, $request->user(), false);

        return back()->with('success', "Akun {$user->username} dipulihkan dalam status nonaktif.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $validated = $request->validate([
            'temporary_password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $this->userManagementService->resetPassword($user, (string) $validated['temporary_password'], $actor);

        return back()->with('success', "Kata sandi sementara untuk {$user->username} telah diatur.");
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Role>
     */
    private function assignableRolesFor(User $actor)
    {
        return Role::query()
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('is_super_admin', false))
            ->orderBy('sort_order')
            ->get();
    }
}
