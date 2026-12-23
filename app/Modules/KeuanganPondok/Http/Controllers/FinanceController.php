<?php

namespace App\Modules\KeuanganPondok\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Http\Requests\GenerateBatchInvoicesRequest;
use App\Modules\KeuanganPondok\Http\Requests\RecordPaymentRequest;
use App\Modules\KeuanganPondok\Http\Requests\StoreFeeTypeRequest;
use App\Modules\KeuanganPondok\Http\Requests\StoreStudentInvoiceRequest;
use App\Modules\KeuanganPondok\Http\Requests\UpdateFeeTypeRequest;
use App\Modules\KeuanganPondok\Http\Requests\VoidFinanceRecordRequest;
use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Services\FinanceReceiptPdfService;
use App\Modules\KeuanganPondok\Services\FinanceService;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Coordinates Keuangan Pondok pages, invoice issuance, Bendahara manual cashiering, voids, and PDF receipts.
 */
class FinanceController extends Controller
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly FinanceReceiptPdfService $receiptPdfService,
    ) {
    }

    public function index(): View
    {
        Gate::authorize('viewAny', StudentInvoice::class);

        $totalReceivables = (float) StudentInvoice::query()
            ->whereIn('status', [StudentInvoice::STATUS_UNPAID, StudentInvoice::STATUS_PARTIAL])
            ->selectRaw('COALESCE(SUM(net_amount - paid_amount), 0) as total')
            ->value('total');

        $totalCollected = (float) PaymentTransaction::query()
            ->where('status', PaymentTransaction::STATUS_VALID)
            ->sum('amount');

        $overdueCount = StudentInvoice::query()->overdue()->count();

        return view('modules.finance.index', [
            'feeTypes' => FeeType::query()->with('educationUnit')->orderBy('code')->get(),
            'students' => Student::query()->where('status', 'aktif')->orderBy('full_name')->get(['id', 'public_id', 'nis', 'full_name', 'education_unit_id']),
            'educationUnits' => EducationUnit::query()->orderBy('name')->get(['id', 'name']),
            'academicYears' => AcademicYear::query()->orderByDesc('is_active')->orderByDesc('name')->get(['id', 'name']),
            'recentPayments' => PaymentTransaction::query()->with(['student', 'invoice.feeType', 'receiver'])->latest('paid_at')->limit(8)->get(),
            'summary' => [
                'total_receivables' => $totalReceivables,
                'total_collected' => $totalCollected,
                'overdue_count' => $overdueCount,
                'active_fee_types' => FeeType::query()->active()->count(),
            ],
        ]);
    }

    public function storeFeeType(StoreFeeTypeRequest $request): RedirectResponse
    {
        Gate::authorize('create', FeeType::class);

        /** @var User $actor */
        $actor = Auth::user();
        $this->financeService->createFeeType($request->validated(), $actor);

        return redirect()->route('finance.index')->with('finance_tab', 'fees')->with('status', 'Jenis biaya baru berhasil disimpan.');
    }

    public function updateFeeType(UpdateFeeTypeRequest $request, FeeType $feeType): RedirectResponse
    {
        Gate::authorize('update', $feeType);

        /** @var User $actor */
        $actor = Auth::user();
        $this->financeService->updateFeeType($feeType, $request->validated(), $actor);

        return redirect()->route('finance.index')->with('finance_tab', 'fees')->with('status', 'Jenis biaya berhasil diperbarui.');
    }

    public function storeInvoice(StoreStudentInvoiceRequest $request): RedirectResponse
    {
        Gate::authorize('create', StudentInvoice::class);

        /** @var User $actor */
        $actor = Auth::user();
        $invoice = $this->financeService->issueInvoice($request->validated(), $actor);

        return redirect()->route('finance.invoices.show', $invoice)
            ->with('status', "Tagihan {$invoice->invoice_number} berhasil diterbitkan.");
    }

    public function generateBatch(GenerateBatchInvoicesRequest $request): RedirectResponse
    {
        Gate::authorize('create', StudentInvoice::class);

        /** @var User $actor */
        $actor = Auth::user();
        $created = $this->financeService->generateBatchInvoices($request->validated(), $actor);

        return redirect()->route('finance.index')
            ->with('status', "{$created} tagihan massal berhasil diterbitkan untuk santri aktif.");
    }

    public function showInvoice(StudentInvoice $studentInvoice): View
    {
        Gate::authorize('view', $studentInvoice);

        $studentInvoice->load(['student.educationUnit', 'feeType', 'academicYear', 'payments.receiver', 'payments.voider', 'voider']);

        return view('modules.finance.show', [
            'invoice' => $studentInvoice,
        ]);
    }

    public function storePayment(RecordPaymentRequest $request, StudentInvoice $studentInvoice): RedirectResponse
    {
        Gate::authorize('collectPayment', $studentInvoice);

        /** @var User $actor */
        $actor = Auth::user();
        $payment = $this->financeService->recordPayment($studentInvoice, $request->validated(), $actor);

        return redirect()->route('finance.invoices.show', $studentInvoice)
            ->with('status', "Pembayaran {$payment->receipt_number} sebesar Rp".number_format((float) $payment->amount, 0, ',', '.').' berhasil dicatat.');
    }

    public function voidInvoice(VoidFinanceRecordRequest $request, StudentInvoice $studentInvoice): RedirectResponse
    {
        Gate::authorize('void', $studentInvoice);

        /** @var User $actor */
        $actor = Auth::user();
        $this->financeService->voidInvoice($studentInvoice, $request->validated('void_reason'), $actor);

        return redirect()->route('finance.invoices.show', $studentInvoice)
            ->with('status', "Tagihan {$studentInvoice->invoice_number} telah dibatalkan (void) dengan jejak audit.");
    }

    public function voidPayment(VoidFinanceRecordRequest $request, PaymentTransaction $paymentTransaction): RedirectResponse
    {
        Gate::authorize('void', $paymentTransaction);

        /** @var User $actor */
        $actor = Auth::user();
        $this->financeService->voidPayment($paymentTransaction, $request->validated('void_reason'), $actor);

        return redirect()->route('finance.invoices.show', $paymentTransaction->invoice)
            ->with('status', "Kuitansi {$paymentTransaction->receipt_number} berhasil dibatalkan (void) dan saldo tagihan diperbarui.");
    }

    public function downloadReceipt(PaymentTransaction $paymentTransaction): Response
    {
        Gate::authorize('view', $paymentTransaction);

        /** @var User $actor */
        $actor = Auth::user();

        return $this->receiptPdfService->stream($paymentTransaction, $actor);
    }
}
