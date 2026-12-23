<?php

namespace App\Modules\PpdbOnline\Livewire;

use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbWave;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Filterable, server-paginated PPDB committee applicant directory.
 */
class PpdbApplicantDirectory extends Component
{
    use WithPagination;

    public ?int $waveId = null;

    public ?int $educationUnitId = null;

    public string $statusFilter = '';

    public string $search = '';

    public function mount(): void
    {
        $this->waveId = PpdbWave::query()->where('is_active', true)->value('id');
    }

    public function updatedWaveId(): void
    {
        $this->resetPage();
    }

    public function updatedEducationUnitId(): void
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

    public function render(): View
    {
        $waves = PpdbWave::query()->orderByDesc('is_active')->orderByDesc('id')->get();
        $units = EducationUnit::query()->active()->orderBy('level_order')->get();

        $applicants = PpdbApplicant::query()
            ->with(['wave', 'educationUnit', 'convertedStudent'])
            ->when($this->waveId, fn ($q) => $q->where('ppdb_wave_id', $this->waveId))
            ->when($this->educationUnitId, fn ($q) => $q->where('education_unit_id', $this->educationUnitId))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function ($q): void {
                $term = '%'.trim($this->search).'%';
                $q->where(function ($sq) use ($term): void {
                    $sq->where('registration_number', 'like', $term)
                        ->orWhere('full_name', 'like', $term)
                        ->orWhere('guardian_phone', 'like', $term);
                });
            })
            ->orderByDesc('submitted_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('modules.ppdb.admin.applicants.partials.directory', [
            'waves' => $waves,
            'units' => $units,
            'applicants' => $applicants,
            'statuses' => PpdbApplicant::STATUS_LABELS,
        ]);
    }
}
