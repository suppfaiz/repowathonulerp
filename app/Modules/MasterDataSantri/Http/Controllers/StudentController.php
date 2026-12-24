<?php

namespace App\Modules\MasterDataSantri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Http\Requests\Student\StoreStudentRequest;
use App\Modules\MasterDataSantri\Http\Requests\Student\UpdateStudentRequest;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Services\StudentService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function __construct(
        private readonly StudentService $studentService,
        private readonly PrivateStorageService $privateStorage,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', Student::class);

        return view('modules.master-data-santri.students.index');
    }

    public function create(): View
    {
        Gate::authorize('create', Student::class);

        return view('modules.master-data-santri.students.create', [
            'units' => EducationUnit::query()->active()->get(),
            'availableUsers' => $this->availableStudentUsers(),
        ]);
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $student = $this->studentService->create(
            $request->validated(),
            $request->user(),
            $request->file('photo')
        );

        return redirect()
            ->route('master-data.students.show', $student)
            ->with('status', "Data santri {$student->full_name} berhasil didaftarkan.");
    }

    public function show(Student $student): View
    {
        Gate::authorize('viewAny', Student::class);
        Gate::authorize('view', $student);

        $student->load([
            'educationUnit',
            'user:id,name,username,email',
            'guardians' => fn ($q) => $q->orderByDesc('student_guardians.is_primary_contact')->orderBy('full_name'),
            'documents.uploader:id,name',
        ]);

        $availableGuardians = auth()->user()?->can('guardians.manage')
            ? Guardian::query()->where('is_active', true)->orderBy('full_name')->get(['id', 'public_id', 'full_name', 'phone'])
            : collect();

        return view('modules.master-data-santri.students.show', [
            'student' => $student,
            'availableGuardians' => $availableGuardians,
        ]);
    }

    public function edit(Student $student): View
    {
        Gate::authorize('update', $student);

        return view('modules.master-data-santri.students.edit', [
            'student' => $student,
            'units' => EducationUnit::query()->orderBy('level_order')->orderBy('name')->get(),
            'availableUsers' => $this->availableStudentUsers($student->user_id),
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $updated = $this->studentService->update(
            $student,
            $request->validated(),
            $request->user(),
            $request->file('photo')
        );

        return redirect()
            ->route('master-data.students.show', $updated)
            ->with('status', 'Data santri berhasil diperbarui.');
    }

    public function archive(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('archive', $student);

        $this->studentService->archive($student, $request->user());

        return redirect()
            ->route('master-data.students.index')
            ->with('status', "Data santri {$student->full_name} telah diarsipkan.");
    }

    public function restore(Request $request, string $publicId): RedirectResponse
    {
        $student = Student::withTrashed()->where('public_id', $publicId)->firstOrFail();
        Gate::authorize('restore', $student);

        $restored = $this->studentService->restore($publicId, $request->user());

        return redirect()
            ->route('master-data.students.show', $restored)
            ->with('status', "Arsip santri {$restored->full_name} berhasil dipulihkan.");
    }

    public function photo(Student $student): StreamedResponse
    {
        Gate::authorize('viewPhoto', $student);

        if (! $student->photo_path || ! str_starts_with($student->photo_path, 'students/photos/')) {
            abort(404);
        }

        return $this->privateStorage->streamPrivateFile($student->photo_path, null, [
            'Cache-Control' => 'private, max-age=1800',
        ]);
    }

    private function availableStudentUsers(?int $currentUserId = null)
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('slug', 'santri'))
            ->where(function ($q) use ($currentUserId): void {
                $q->whereDoesntHave('studentProfile');
                if ($currentUserId !== null) {
                    $q->orWhere('id', $currentUserId);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email']);
    }
}
