<?php

namespace App\Modules\KeuanganPondok\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Models\TransferSubmission;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use App\Modules\SystemSettingsAudit\Services\SettingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class TransferService
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly PrivateStorageService $storage,
        private readonly AuditLogService $audit,
        private readonly FinanceService $finance,
    ) {
    }

    public function destination(): ?array
    {
        $bank = [
            'bank' => $this->settings->get('finance.bank'),
            'number' => $this->settings->get('finance.number'),
            'holder' => $this->settings->get('finance.holder'),
        ];

        return in_array(null, $bank, true) || in_array('', $bank, true) ? null : $bank;
    }

    public function authorizeParent(User $user, StudentInvoice $invoice): void
    {
        abort_unless($user->hasRole('wali-santri') && $user->can('portal.operational.view')
            && Student::query()->whereKey($invoice->student_id)
                ->whereHas('guardians', fn ($q) => $q->where('user_id', $user->id)->where('is_active', true))->exists(), 403);
        abort_if($invoice->status === StudentInvoice::STATUS_VOID, 404);
    }

    public function submit(StudentInvoice $invoice, array $data, User $actor): void
    {
        $this->authorizeParent($actor, $invoice);
        $destination = $this->destination();
        if (! $destination || $data['destination_number'] !== $destination['number']) {
            throw ValidationException::withMessages(['proof' => 'Rekening tujuan berubah atau belum diatur. Periksa kembali rekening dengan bendahara.']);
        }

        try {
            $file = $this->storage->storePrivateDocument($data['proof'], 'finance/transfers', 'transfer');
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['proof' => $e->getMessage()]);
        }

        try {
            DB::transaction(function () use ($invoice, $actor, $data, $file, $destination): void {
                $locked = StudentInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
                $this->authorizeParent($actor, $locked);
                if ($locked->remaining_balance < (float) $data['amount'] || $locked->status === StudentInvoice::STATUS_PAID) {
                    throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa tagihan. Periksa kembali saldo tagihan.']);
                }
                if ($locked->latestTransfer?->status === 'pending') {
                    throw ValidationException::withMessages(['proof' => 'Bukti sebelumnya masih menunggu verifikasi.']);
                }
                $submission = TransferSubmission::create([
                    'student_invoice_id' => $locked->id,
                    'submitted_by' => $actor->id,
                    'amount' => $data['amount'],
                    'transfer_date' => $data['transfer_date'],
                    'sender_name' => $data['sender_name'],
                    'sender_reference' => $data['sender_reference'] ?? null,
                    'proof_path' => $file['path'],
                    'destination' => $destination,
                    'status' => 'pending',
                ]);
                $this->audit->record(
                    'finance.transfer_submitted',
                    'finance',
                    "Bukti transfer untuk {$locked->invoice_number} dikirim.",
                    $actor,
                    TransferSubmission::class,
                    $submission->public_id,
                    newValues: ['amount' => $submission->amount]
                );
            });
        } catch (Throwable $e) {
            $this->storage->deleteIfExists($file['path']);
            if ($e instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['proof' => 'Bukti transfer sudah diterima. Periksa status tagihan.']);
            }
            throw $e;
        }
    }

    public function review(TransferSubmission $submission, array $data, User $actor): void
    {
        abort_unless($actor->can('finance.collect_payment') && $actor->can('finance.view'), 403);
        DB::transaction(function () use ($submission, $data, $actor): void {
            $invoice = StudentInvoice::withTrashed()->lockForUpdate()->findOrFail($submission->student_invoice_id);
            $transfer = TransferSubmission::query()->lockForUpdate()->findOrFail($submission->id);
            abort_if($transfer->submitted_by === $actor->id, 403);
            if ($transfer->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Bukti transfer ini sudah diproses.']);
            }

            $approved = $data['decision'] === 'approve';
            $payment = null;
            if ($approved) {
                if ($invoice->trashed() || $invoice->status === StudentInvoice::STATUS_VOID) {
                    throw ValidationException::withMessages(['decision' => 'Tagihan telah dibatalkan. Tolak bukti dan hubungi wali untuk tindak lanjut.']);
                }
                if (round((float) $data['bank_amount'], 2) !== (float) $transfer->amount) {
                    throw ValidationException::withMessages(['bank_amount' => 'Nominal mutasi tidak sama dengan nominal yang dilaporkan wali.']);
                }
                $payment = $this->finance->recordPayment($invoice, [
                    'amount' => $transfer->amount,
                    'payment_method' => 'transfer_manual',
                    'reference_number' => $data['reference_number'],
                    'paid_at' => $data['bank_date'],
                    'notes' => "Rekonsiliasi transfer {$transfer->public_id}",
                ], $actor);
            }

            $transfer->update([
                'status' => $approved ? 'approved' : 'rejected',
                'pending_slot' => null,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'payment_transaction_id' => $payment?->id,
                'rejection_reason' => $approved ? null : $data['reason'],
            ]);
            $this->audit->record(
                'finance.transfer_'.$transfer->status,
                'finance',
                ($approved ? 'Menyetujui' : 'Menolak')." transfer untuk {$invoice->invoice_number}.",
                $actor,
                TransferSubmission::class,
                $transfer->public_id,
                newValues: ['status' => $transfer->status, 'receipt' => $payment?->receipt_number, 'reason' => $transfer->rejection_reason]
            );
        });
    }
}
