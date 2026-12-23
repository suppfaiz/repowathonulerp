<?php

namespace App\Modules\AbsensiPerizinan\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AbsensiPerizinan\Http\Requests\RecordPermissionReturnRequest;
use App\Modules\AbsensiPerizinan\Http\Requests\ReviewStudentPermissionRequest;
use App\Modules\AbsensiPerizinan\Http\Requests\StoreStudentPermissionRequest;
use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\AbsensiPerizinan\Services\PermissionService;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Coordinates student leave permission requests, approvals, rejections, and return check-ins.
 */
class PermissionController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService,
    ) {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', StudentPermission::class);

        $status = $request->string('status')->toString();

        $permissions = StudentPermission::query()
            ->with(['student.educationUnit', 'requester', 'approver', 'returnRecorder'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('modules.permissions.index', [
            'permissions' => $permissions,
            'activeStudents' => Student::query()->where('status', 'aktif')->orderBy('full_name')->get(['id', 'nis', 'full_name']),
            'permissionTypes' => StudentPermission::PERMISSION_TYPES,
            'selectedStatus' => $status,
        ]);
    }

    public function store(StoreStudentPermissionRequest $request): RedirectResponse
    {
        Gate::authorize('create', StudentPermission::class);

        /** @var User $actor */
        $actor = Auth::user();
        $permission = $this->permissionService->requestPermission($request->validated(), $actor);

        return redirect()->route('permissions.index')
            ->with('status', "Pengajuan izin {$permission->permission_number} berhasil dibuat.");
    }

    public function approve(ReviewStudentPermissionRequest $request, StudentPermission $studentPermission): RedirectResponse
    {
        Gate::authorize('approve', $studentPermission);

        /** @var User $actor */
        $actor = Auth::user();
        $this->permissionService->approve($studentPermission, $actor, $request->validated('approval_notes'));

        return redirect()->route('permissions.index')
            ->with('status', "Izin {$studentPermission->permission_number} telah disetujui.");
    }

    public function reject(ReviewStudentPermissionRequest $request, StudentPermission $studentPermission): RedirectResponse
    {
        Gate::authorize('approve', $studentPermission);

        /** @var User $actor */
        $actor = Auth::user();
        $this->permissionService->reject($studentPermission, $actor, $request->validated('approval_notes'));

        return redirect()->route('permissions.index')
            ->with('status', "Izin {$studentPermission->permission_number} telah ditolak.");
    }

    public function recordReturn(RecordPermissionReturnRequest $request, StudentPermission $studentPermission): RedirectResponse
    {
        Gate::authorize('approve', $studentPermission);

        /** @var User $actor */
        $actor = Auth::user();
        $updated = $this->permissionService->recordReturn(
            permission: $studentPermission,
            actor: $actor,
            actualReturnedAt: $request->validated('actual_returned_at'),
            notes: $request->validated('approval_notes'),
        );

        return redirect()->route('permissions.index')
            ->with('status', "Kepulangan {$updated->permission_number} dicatat ({$updated->statusLabel()}).");
    }
}
