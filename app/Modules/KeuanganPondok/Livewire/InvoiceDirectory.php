<?php

namespace App\Modules\KeuanganPondok\Livewire;

use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Paginated filterable directory of student invoices and arrears.
 */
class InvoiceDirectory extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    #[Url(except: '')]
    public string $feeTypeId = '';

    #[Url(except: false)]
    public bool $onlyOverdue = false;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingFeeTypeId(): void
    {
        $this->resetPage();
    }

    public function updatingOnlyOverdue(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'status', 'feeTypeId', 'onlyOverdue']);
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('viewAny', StudentInvoice::class);

        $invoices = StudentInvoice::query()
            ->with(['student.educationUnit', 'feeType'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('invoice_number', 'like', $term)
                        ->orWhere('billing_period', 'like', $term)
                        ->orWhereHas('student', function ($studentQuery) use ($term): void {
                            $studentQuery->where('full_name', 'like', $term)
                                ->orWhere('nis', 'like', $term);
                        });
                });
            })
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->feeTypeId !== '', fn ($q) => $q->where('fee_type_id', (int) $this->feeTypeId))
            ->when($this->onlyOverdue, fn ($q) => $q->overdue())
            ->latest('due_date')
            ->latest('id')
            ->paginate(12);

        return view('modules.finance.partials.invoice-directory', [
            'invoices' => $invoices,
            'feeTypes' => FeeType::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
