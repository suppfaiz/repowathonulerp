<?php

namespace App\Modules\KeuanganPondok\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Models\TransferSubmission;
use App\Modules\KeuanganPondok\Services\TransferService;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransferController extends Controller
{
    public function __construct(private readonly TransferService $transfers)
    {
    }

    public function pay(Request $request, StudentInvoice $invoice): View
    {
        $this->transfers->authorizeParent($request->user(), $invoice);

        return view('modules.portal.pay', [
            'invoice' => $invoice->load('student', 'feeType', 'latestTransfer'),
            'bank' => $this->transfers->destination(),
        ]);
    }

    public function submit(Request $request, StudentInvoice $invoice): RedirectResponse
    {
        $this->transfers->authorizeParent($request->user(), $invoice);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1'],
            'destination_number' => ['required', 'string'],
            'transfer_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'sender_name' => ['required', 'string', 'max:120'],
            'sender_reference' => ['nullable', 'string', 'max:100'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);
        $this->transfers->submit($invoice, $data, $request->user());

        return redirect()->route('portal.billing.index', ['student' => $invoice->student->public_id])
            ->with('status', 'Bukti terkirim dan menunggu verifikasi bendahara.');
    }

    private function authorizeReviewer(): void
    {
        Gate::authorize('finance.view');
        Gate::authorize('finance.collect_payment');
    }

    public function index(Request $request): View
    {
        $this->authorizeReviewer();
        $status = $request->validate(['status' => ['sometimes', 'in:pending,approved,rejected']])['status'] ?? 'pending';
        $query = TransferSubmission::with(['invoice.student', 'invoice.feeType', 'payment', 'submitter', 'reviewer'])
            ->where('status', $status);
        $status === 'pending' ? $query->oldest('id') : $query->latest('reviewed_at');

        return view('modules.finance.reconciliation', [
            'bank' => $this->transfers->destination(),
            'status' => $status,
            'pending' => TransferSubmission::where('status', 'pending')->count(),
            'transfers' => $query->paginate(10)->withQueryString(),
        ]);
    }

    public function saveBank(Request $request, SettingService $settings): RedirectResponse
    {
        $this->authorizeReviewer();
        Gate::authorize('settings.update');
        $data = $request->validate([
            'bank' => ['required', 'string', 'max:80'],
            'number' => ['required', 'string', 'regex:/^[0-9]{5,34}$/'],
            'holder' => ['required', 'string', 'max:120'],
        ]);
        $settings->update(['finance.bank' => $data['bank'], 'finance.number' => $data['number'], 'finance.holder' => $data['holder']], [], $request->user());

        return back()->with('status', 'Rekening tujuan pembayaran diperbarui.');
    }

    public function proof(TransferSubmission $transfer, PrivateStorageService $storage, AuditLogService $audit): StreamedResponse
    {
        $this->authorizeReviewer();
        abort_unless(str_starts_with($transfer->proof_path, 'finance/transfers/'), 404);
        $audit->record('finance.proof_downloaded', 'finance', 'Mengunduh bukti transfer.', auditableType: TransferSubmission::class, auditableId: $transfer->public_id);

        return $storage->streamPrivateFile(
            $transfer->proof_path,
            'Bukti-'.$transfer->public_id.'.'.pathinfo($transfer->proof_path, PATHINFO_EXTENSION),
            ['Cache-Control' => 'private, no-store']
        );
    }

    public function review(Request $request, TransferSubmission $transfer): RedirectResponse
    {
        $this->authorizeReviewer();
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'bank_amount' => ['exclude_unless:decision,approve', 'required', 'numeric', 'decimal:0,2', 'min:1'],
            'bank_date' => ['exclude_unless:decision,approve', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'reference_number' => ['exclude_unless:decision,approve', 'required', 'string', 'max:100'],
            'reason' => ['exclude_unless:decision,reject', 'required', 'string', 'min:5', 'max:500'],
        ]);
        $this->transfers->review($transfer, $data, $request->user());

        return redirect()->route('finance.reconciliation.index')->with('status', $data['decision'] === 'approve'
            ? 'Pembayaran tercatat dan kuitansi telah terbit.' : 'Bukti ditolak. Wali dapat melihat alasannya di Billing.');
    }
}
