<?php

namespace App\Modules\MasterDataPegawai\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataPegawai\Http\Requests\StoreStaffRequest;
use App\Modules\MasterDataPegawai\Http\Requests\UpdateStaffRequest;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataPegawai\Services\StaffExportService;
use App\Modules\MasterDataPegawai\Services\StaffService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StaffController extends Controller
{
    public function __construct(
        private readonly StaffService $staffService,
        private readonly StaffExportService $staffExportService,
        private readonly PrivateStorageService $privateStorageService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', StaffMember::class);

        return view('modules.master-data-pegawai.staff.index');
    }

    public function create(): View
    {
        Gate::authorize('create', StaffMember::class);

        return view('modules.master-data-pegawai.staff.create', [
            'units' => EducationUnit::query()->where('is_active', true)->orderBy('level_order')->get(),
            'availableUsers' => $this->availableStaffUsers(),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $staff = $this->staffService->create(
            $request->validated(),
            $request->file('photo'),
            $request->user(),
        );

        return redirect()
            ->route('master-data.staff.show', $staff)
            ->with('status', "Data SDM {$staff->full_name} berhasil ditambahkan.");
    }

    public function show(StaffMember $staffMember): View
    {
        Gate::authorize('view', $staffMember);

        $staffMember->load([
            'user:id,name,username,email',
            'teacher.primaryEducationUnit:id,code,name',
            'employee',
            'documents',
        ]);

        return view('modules.master-data-pegawai.staff.show', [
            'staff' => $staffMember,
        ]);
    }

    public function edit(StaffMember $staffMember): View
    {
        Gate::authorize('update', $staffMember);

        $staffMember->load(['teacher', 'employee', 'user']);

        return view('modules.master-data-pegawai.staff.edit', [
            'staff' => $staffMember,
            'units' => EducationUnit::query()->orderBy('level_order')->get(),
            'availableUsers' => $this->availableStaffUsers($staffMember->user_id),
        ]);
    }

    public function update(UpdateStaffRequest $request, StaffMember $staffMember): RedirectResponse
    {
        $updated = $this->staffService->update(
            $staffMember,
            $request->validated(),
            $request->file('photo'),
            $request->user(),
        );

        return redirect()
            ->route('master-data.staff.show', $updated)
            ->with('status', 'Data guru/pegawai berhasil diperbarui.');
    }

    public function destroy(Request $request, StaffMember $staffMember): RedirectResponse
    {
        Gate::authorize('archive', $staffMember);

        $this->staffService->archive($staffMember, $request->user());

        return redirect()
            ->route('master-data.staff.index')
            ->with('status', "Data SDM {$staffMember->full_name} berhasil diarsipkan.");
    }

    public function restore(Request $request, string $publicId): RedirectResponse
    {
        $staff = StaffMember::withTrashed()->where('public_id', $publicId)->firstOrFail();
        Gate::authorize('restore', $staff);

        $restored = $this->staffService->restore($publicId, $request->user());

        return redirect()
            ->route('master-data.staff.show', $restored)
            ->with('status', "Data SDM {$restored->full_name} berhasil dipulihkan.");
    }

    public function photo(StaffMember $staffMember): StreamedResponse
    {
        Gate::authorize('viewPhoto', $staffMember);

        if (! $staffMember->photo_path) {
            abort(404);
        }

        abort_unless(str_starts_with($staffMember->photo_path, 'staff/photos/'), 404);

        return $this->privateStorageService->streamPrivateFile($staffMember->photo_path);
    }

    public function export(Request $request): Response
    {
        Gate::authorize('export', StaffMember::class);

        return $this->staffExportService->export(
            (string) $request->query('format', 'xlsx'),
            $request->only(['search', 'personnel_category', 'employment_status', 'unit_id']),
            $request->user(),
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function availableStaffUsers(?int $currentUserId = null): Collection
    {
        return User::query()
            ->where(function ($q) use ($currentUserId): void {
                $q->whereDoesntHave('staffMember');
                if ($currentUserId !== null) {
                    $q->orWhere('id', $currentUserId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email']);
    }
}
