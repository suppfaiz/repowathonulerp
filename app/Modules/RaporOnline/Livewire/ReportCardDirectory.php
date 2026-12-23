<?php

namespace App\Modules\RaporOnline\Livewire;

use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Services\ReportCardWorkflowService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Role-scoped directory for homeroom verification, principal approval, finalization, and publication.
 */
class ReportCardDirectory extends Component
{
    use WithPagination;

    public ?int $semesterId = null;

    public ?int $educationUnitId = null;

    public ?int $classroomId = null;

    public string $statusFilter = '';

    public string $search = '';

    public function mount(?int $initialSemesterId = null, ?int $initialClassroomId = null): void
    {
        $this->semesterId = $initialSemesterId
            ?? Semester::query()->active()->value('id')
            ?? Semester::query()->latest('id')->value('id');
        $this->classroomId = $initialClassroomId;
    }

    public function updatedSemesterId(): void
    {
        $this->resetPage();
    }

    public function updatedEducationUnitId(): void
    {
        $this->classroomId = null;
        $this->resetPage();
    }

    public function updatedClassroomId(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function initializeClassroomCards(ReportCardWorkflowService $workflowService): void
    {
        $user = auth()->user();
        if (! $user || ! $this->classroomId || ! $this->semesterId) {
            return;
        }

        $classroom = Classroom::query()->find($this->classroomId);
        $semester = Semester::query()->find($this->semesterId);
        if (! $classroom || ! $semester) {
            return;
        }

        if (! $user->can('verifyClassroom', [ReportCard::class, $classroom]) && ! $user->can('report-cards.approve')) {
            abort(403);
        }

        $created = $workflowService->ensureClassroomReportCardsInitialized($classroom, $semester, $user);
        session()->flash('status', "{$created} draf rapor santri berhasil disiapkan untuk kelas {$classroom->name}.");
    }

    public function render(): View
    {
        Gate::authorize('viewAny', ReportCard::class);
        $user = auth()->user();
        $isHomeroomScopedOnly = $user
            && $user->hasRole('wali-kelas')
            && ! $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik', 'pengasuh', 'kepala-sekolah']);

        $semesters = Semester::query()->with('academicYear')->orderByDesc('is_active')->orderByDesc('id')->get();
        $units = EducationUnit::query()->active()->orderBy('level_order')->get();

        $classrooms = Classroom::query()
            ->with('educationUnit')
            ->active()
            ->when($this->educationUnitId, fn ($q) => $q->where('education_unit_id', $this->educationUnitId))
            ->when($isHomeroomScopedOnly, fn ($q) => $q->whereHas('homeroomTeacher.staffMember', fn ($sq) => $sq->where('user_id', $user->id)))
            ->orderBy('grade_order')
            ->orderBy('name')
            ->get();

        $cards = ReportCard::query()
            ->with(['student', 'classroom.homeroomTeacher.staffMember', 'educationUnit', 'semester'])
            ->when($this->semesterId, fn ($q) => $q->where('semester_id', $this->semesterId))
            ->when($this->educationUnitId, fn ($q) => $q->where('education_unit_id', $this->educationUnitId))
            ->when($this->classroomId, fn ($q) => $q->where('classroom_id', $this->classroomId))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($isHomeroomScopedOnly, fn ($q) => $q->whereHas('classroom.homeroomTeacher.staffMember', fn ($sq) => $sq->where('user_id', $user->id)))
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->whereHas('student', fn ($sq) => $sq->where('full_name', 'like', $term)->orWhere('nis', 'like', $term));
            })
            ->orderBy('classroom_id')
            ->orderBy('id')
            ->paginate(15);

        $selectedClassroom = $this->classroomId ? $classrooms->firstWhere('id', $this->classroomId) : null;

        return view('modules.report-cards.partials.report-card-directory', [
            'semesters' => $semesters,
            'units' => $units,
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'cards' => $cards,
            'statuses' => ReportCard::STATUS_LABELS,
        ]);
    }
}
