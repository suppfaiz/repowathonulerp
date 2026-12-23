<?php

namespace App\Modules\RaporOnline\Livewire;

use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\ReportCardPdfBatch;
use App\Modules\RaporOnline\Services\ReportCardPdfBatchService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Shared-hosting chunked PDF export stepper allowing reliable cPanel classroom ZIP generation.
 */
class ChunkedPdfExporter extends Component
{
    public ?int $selectedSemesterId = null;

    public ?int $selectedClassroomId = null;

    public int $chunkSize = 5;

    public ?string $activeBatchPublicId = null;

    public function mount(): void
    {
        $this->selectedSemesterId = Semester::query()->active()->value('id')
            ?? Semester::query()->latest('id')->value('id');
    }

    public function startBatch(ReportCardPdfBatchService $batchService): void
    {
        $user = auth()->user();
        if (! $user || ! $this->selectedClassroomId || ! $this->selectedSemesterId) {
            return;
        }

        $classroom = Classroom::query()->findOrFail($this->selectedClassroomId);
        $semester = Semester::query()->findOrFail($this->selectedSemesterId);

        if ($user->hasRole('wali-kelas') && ! $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik', 'pengasuh', 'kepala-sekolah'])) {
            Gate::authorize('verifyClassroom', [ReportCard::class, $classroom]);
        } else {
            Gate::authorize('report-cards.export');
        }

        $batch = $batchService->startBatch($classroom, $semester, $this->chunkSize, $user);
        $this->activeBatchPublicId = $batch->public_id;
    }

    public function processChunk(ReportCardPdfBatchService $batchService): void
    {
        $user = auth()->user();
        if (! $user || ! $this->activeBatchPublicId) {
            return;
        }

        $batch = ReportCardPdfBatch::query()->where('public_id', $this->activeBatchPublicId)->firstOrFail();
        $updated = $batchService->processNextChunk($batch, $user);
        $this->activeBatchPublicId = $updated->public_id;
    }

    public function render(): View
    {
        Gate::authorize('report-cards.export');
        $user = auth()->user();
        $isHomeroomOnly = $user
            && $user->hasRole('wali-kelas')
            && ! $user->hasAnyRole(['super-administrator', 'administrator-pondok', 'admin-akademik', 'pengasuh', 'kepala-sekolah']);

        $semesters = Semester::query()->with('academicYear')->orderByDesc('is_active')->orderByDesc('id')->get();
        $classrooms = Classroom::query()
            ->with('educationUnit')
            ->active()
            ->when($isHomeroomOnly, fn ($q) => $q->whereHas('homeroomTeacher.staffMember', fn ($sq) => $sq->where('user_id', $user->id)))
            ->orderBy('grade_order')
            ->orderBy('name')
            ->get();

        $activeBatch = $this->activeBatchPublicId
            ? ReportCardPdfBatch::query()->with(['classroom', 'semester'])->where('public_id', $this->activeBatchPublicId)->first()
            : null;

        $recentBatches = ReportCardPdfBatch::query()
            ->with(['classroom', 'semester', 'requester'])
            ->when($isHomeroomOnly, fn ($q) => $q->where('requested_by', $user->id))
            ->latest('id')
            ->limit(10)
            ->get();

        return view('modules.report-cards.batches.partials.chunked-exporter', [
            'semesters' => $semesters,
            'classrooms' => $classrooms,
            'activeBatch' => $activeBatch,
            'recentBatches' => $recentBatches,
        ]);
    }
}
