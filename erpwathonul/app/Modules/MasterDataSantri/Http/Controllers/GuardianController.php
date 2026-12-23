<?php

namespace App\Modules\MasterDataSantri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Http\Requests\Guardian\AttachStudentGuardianRequest;
use App\Modules\MasterDataSantri\Http\Requests\Guardian\StoreGuardianRequest;
use App\Modules\MasterDataSantri\Http\Requests\Guardian\UpdateGuardianRequest;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Policies\StudentPolicy;
use App\Modules\MasterDataSantri\Services\GuardianService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

class GuardianController extends Controller
{
    public function __construct(
        private readonly GuardianService $guardianService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Guardian::class);

        return view('modules.master-data-santri.guardians.index');
    }

    public function create(): View
    {
        Gate::authorize('create', Guardian::class);

        return view('modules.master-data-santri.guardians.create', [
            'availableUsers' => $this->availableGuardianUsers(),
            'availableStudents' => $this->availableStudents(),
        ]);
    }

    public function store(StoreGuardianRequest $request): RedirectResponse
    {
        $guardian = $this->guardianService->create($request->validated(), $request->user());

        return redirect()
            ->route('master-data.guardians.show', $guardian)
            ->with('status', "Data wali santri {$guardian->full_name} berhasil ditambahkan.");
    }

    public function show(Guardian $guardian): View
    {
        Gate::authorize('view', $guardian);

        $guardian->load([
            'user:id,name,username,email',
            'students.educationUnit:id,code,name',
        ]);

        return view('modules.master-data-santri.guardians.show', [
            'availableStudents' => $guardian->is_active ? $this->availableStudents($guardian) : null,
            'guardian' => $guardian,
        ]);
    }

    public function edit(Guardian $guardian): View
    {
        Gate::authorize('update', $guardian);

        return view('modules.master-data-santri.guardians.edit', [
            'guardian' => $guardian,
            'availableUsers' => $this->availableGuardianUsers($guardian->user_id),
            'availableStudents' => $this->availableStudents($guardian),
        ]);
    }

    public function update(UpdateGuardianRequest $request, Guardian $guardian): RedirectResponse
    {
        $updated = $this->guardianService->update($guardian, $request->validated(), $request->user());

        return redirect()
            ->route('master-data.guardians.show', $updated)
            ->with('status', 'Data wali santri berhasil diperbarui.');
    }

    public function destroy(Request $request, Guardian $guardian): RedirectResponse
    {
        Gate::authorize('delete', $guardian);

        try {
            $this->guardianService->archive($guardian, $request->user());
        } catch (RuntimeException $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('master-data.guardians.index')
            ->with('status', "Data wali {$guardian->full_name} telah diarsipkan.");
    }

    public function attachChild(AttachStudentGuardianRequest $request, Guardian $guardian): RedirectResponse
    {
        Gate::authorize('view', $guardian);
        abort_unless($guardian->is_active, 403);
        $student = $this->guardianService->linkSelectedStudent($guardian, $request->validated(), $request->user());

        return redirect()->route('master-data.guardians.show', $guardian)
            ->with('status', "{$student->full_name} berhasil ditautkan ke {$guardian->full_name}.");
    }

    public function attachStudent(AttachStudentGuardianRequest $request, Student $student): RedirectResponse
    {
        $guardian = Guardian::query()->findOrFail((int) $request->validated('guardian_id'));

        $this->guardianService->attachToStudent($student, $guardian, $request->validated(), $request->user());

        return redirect()
            ->route('master-data.students.show', $student)
            ->with('status', "Wali {$guardian->full_name} berhasil ditautkan ke santri.");
    }

    public function detachStudent(Request $request, Student $student, Guardian $guardian): RedirectResponse
    {
        Gate::authorize('manage', Guardian::class);

        $this->guardianService->detachFromStudent($student, $guardian, $request->user());

        return redirect()
            ->route('master-data.students.show', $student)
            ->with('status', "Tautan wali {$guardian->full_name} dilepas.");
    }

    private function availableStudents(?Guardian $guardian = null)
    {
        $user = request()->user();
        if (! $user->can('manage', Guardian::class) || ! $user->can('viewAny', Student::class)
            || ! app(StudentPolicy::class)->hasBroadAccess($user)) {
            return null;
        }

        return Student::query()->whereNotIn('id', $guardian?->students->modelKeys() ?? [])
            ->orderBy('full_name')->get(['id', 'full_name', 'nis']);
    }

    private function availableGuardianUsers(?int $currentUserId = null)
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('slug', 'wali-santri'))
            ->where(function ($q) use ($currentUserId): void {
                $q->whereDoesntHave('guardianProfile');
                if ($currentUserId !== null) {
                    $q->orWhere('id', $currentUserId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email']);
    }
}
