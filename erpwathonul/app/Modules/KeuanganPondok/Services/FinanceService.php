<?php

namespace App\Modules\KeuanganPondok\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Services\Contracts\PaymentGatewayDriverInterface;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Handles pesantren fee definitions, invoice generation with scholarships, transactional manual cashiering, and audited voids.
 */
class FinanceService
{
    public function __construct(
        private readonly PaymentGatewayDriverInterface $gatewayDriver,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function calculateNetAmount(float $grossAmount, float $discountAmount = 0.0): float
    {
        if ($grossAmount < 0 || $discountAmount < 0) {
            throw ValidationException::withMessages([
                'discount_amount' => 'Nominal tagihan dan potongan tidak boleh bernilai negatif.',
            ]);
        }

        return round(max(0.0, $grossAmount - $discountAmount), 2);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createFeeType(array $data, User $actor): FeeType
    {
        $feeType = FeeType::query()->create([
            'education_unit_id' => $data['education_unit_id'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'billing_cycle' => (string) $data['billing_cycle'],
            'default_amount' => round((float) $data['default_amount'], 2),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'finance.fee_type_created',
            module: 'finance',
            description: "Menambahkan jenis biaya {$feeType->code} ({$feeType->name}).",
            actor: $actor,
            auditableType: FeeType::class,
            auditableId: $feeType->public_id,
            newValues: $feeType->only(['code', 'name', 'billing_cycle', 'default_amount', 'is_active']),
        );

        return $feeType;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateFeeType(FeeType $feeType, array $data, User $actor): FeeType
    {
        $old = $feeType->only(['code', 'name', 'billing_cycle', 'default_amount', 'is_active']);

        $feeType->update([
            'education_unit_id' => $data['education_unit_id'] ?? null,
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'billing_cycle' => (string) $data['billing_cycle'],
            'default_amount' => round((float) $data['default_amount'], 2),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'updated_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'finance.fee_type_updated',
            module: 'finance',
            description: "Memperbarui jenis biaya {$feeType->code} ({$feeType->name}).",
            actor: $actor,
            auditableType: FeeType::class,
            auditableId: $feeType->public_id,
            oldValues: $old,
            newValues: $feeType->only(['code', 'name', 'billing_cycle', 'default_amount', 'is_active']),
        );

        return $feeType;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function issueInvoice(array $data, User $actor): StudentInvoice
    {
        return DB::transaction(function () use ($data, $actor): StudentInvoice {
            $feeType = FeeType::query()->findOrFail((int) $data['fee_type_id']);
            if (! $feeType->is_active) {
                throw ValidationException::withMessages([
                    'fee_type_id' => 'Jenis biaya nonaktif tidak dapat digunakan untuk menerbitkan tagihan baru.',
                ]);
            }

            $student = Student::query()->findOrFail((int) $data['student_id']);

            $grossAmount = isset($data['gross_amount']) && $data['gross_amount'] !== ''
                ? round((float) $data['gross_amount'], 2)
                : round((float) $feeType->default_amount, 2);

            $discountAmount = round((float) ($data['discount_amount'] ?? 0), 2);
            $netAmount = $this->calculateNetAmount($grossAmount, $discountAmount);

            $invoice = StudentInvoice::query()->create([
                'invoice_number' => $this->generateUniqueInvoiceNumber(),
                'student_id' => $student->id,
                'fee_type_id' => $feeType->id,
                'academic_year_id' => $data['academic_year_id'] ?? null,
                'billing_period' => $data['billing_period'] ?? null,
                'due_date' => $data['due_date'],
                'gross_amount' => $grossAmount,
                'discount_amount' => $discountAmount,
                'discount_note' => $data['discount_note'] ?? null,
                'net_amount' => $netAmount,
                'paid_amount' => 0.00,
                'status' => $netAmount <= 0 ? StudentInvoice::STATUS_PAID : StudentInvoice::STATUS_UNPAID,
                'external_reference' => $data['external_reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'finance.invoice_issued',
                module: 'finance',
                description: "Menerbitkan tagihan {$invoice->invoice_number} untuk {$student->full_name} sebesar Rp".number_format($netAmount, 0, ',', '.').'.',
                actor: $actor,
                auditableType: StudentInvoice::class,
                auditableId: $invoice->public_id,
                newValues: [
                    'invoice_number' => $invoice->invoice_number,
                    'student_id' => $student->id,
                    'fee_type_id' => $feeType->id,
                    'gross_amount' => $grossAmount,
                    'discount_amount' => $discountAmount,
                    'net_amount' => $netAmount,
                    'status' => $invoice->status,
                ],
            );

            return $invoice;
        });
    }

    /**
     * Generate invoices for active students optionally filtered by education unit without duplicating an existing non-void invoice for the same student/fee_type/period.
     *
     * @param  array<string, mixed>  $data
     */
    public function generateBatchInvoices(array $data, User $actor): int
    {
        return DB::transaction(function () use ($data, $actor): int {
            $feeType = FeeType::query()->findOrFail((int) $data['fee_type_id']);
            $billingPeriod = trim((string) $data['billing_period']);

            $students = Student::query()
                ->where('status', 'aktif')
                ->when(! empty($data['education_unit_id']), fn ($q) => $q->where('education_unit_id', (int) $data['education_unit_id']))
                ->orderBy('id')
                ->get();

            $created = 0;

            foreach ($students as $student) {
                $exists = StudentInvoice::query()
                    ->where('student_id', $student->id)
                    ->where('fee_type_id', $feeType->id)
                    ->where('billing_period', $billingPeriod)
                    ->where('status', '!=', StudentInvoice::STATUS_VOID)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $this->issueInvoice([
                    'student_id' => $student->id,
                    'fee_type_id' => $feeType->id,
                    'academic_year_id' => $data['academic_year_id'] ?? null,
                    'billing_period' => $billingPeriod,
                    'due_date' => $data['due_date'],
                    'gross_amount' => (float) $feeType->default_amount,
                    'discount_amount' => (float) ($data['discount_amount'] ?? 0),
                    'discount_note' => $data['discount_note'] ?? null,
                ], $actor);

                $created++;
            }

            $this->auditLogService->record(
                event: 'finance.batch_invoices_generated',
                module: 'finance',
                description: "Menerbitkan {$created} tagihan massal {$feeType->name} periode {$billingPeriod}.",
                actor: $actor,
                auditableType: FeeType::class,
                auditableId: $feeType->public_id,
                newValues: ['billing_period' => $billingPeriod, 'created_count' => $created],
            );

            return $created;
        });
    }

    /**
     * Record a manual cashier payment inside an atomic pessimistic lock.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(StudentInvoice $invoice, array $data, User $actor): PaymentTransaction
    {
        return DB::transaction(function () use ($invoice, $data, $actor): PaymentTransaction {
            /** @var StudentInvoice $lockedInvoice */
            $lockedInvoice = StudentInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if ($lockedInvoice->status === StudentInvoice::STATUS_VOID) {
                throw ValidationException::withMessages([
                    'amount' => 'Tagihan berstatus Dibatalkan tidak dapat menerima pembayaran.',
                ]);
            }

            $remaining = round((float) $lockedInvoice->net_amount - (float) $lockedInvoice->paid_amount, 2);

            if ($lockedInvoice->status === StudentInvoice::STATUS_PAID || $remaining <= 0.0) {
                throw ValidationException::withMessages([
                    'amount' => 'Tagihan ini sudah Lunas dan tidak memiliki sisa tunggakan.',
                ]);
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0.0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran harus lebih besar dari Rp0.',
                ]);
            }

            if ($amount > $remaining + 0.0001) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran melebihi sisa tagihan sebesar Rp'.number_format($remaining, 0, ',', '.').'.',
                ]);
            }

            $bankKey = null;
            if (($data['payment_method'] ?? null) === 'transfer_manual' && filled($data['reference_number'] ?? null)) {
                $bankKey = Str::upper(trim($data['reference_number']));
                if (PaymentTransaction::where('bank_reference_key', $bankKey)
                    ->orWhere(fn ($q) => $q->where('payment_method', 'transfer_manual')
                        ->whereRaw('UPPER(TRIM(reference_number)) = ?', [$bankKey]))->exists()) {
                    throw ValidationException::withMessages(['reference_number' => 'Referensi mutasi bank ini sudah tercatat.']);
                }
            }

            $gatewayMeta = $this->gatewayDriver->buildTransactionMetadata($lockedInvoice, $data);

            try {
                $payment = PaymentTransaction::query()->create([
                    'bank_reference_key' => $bankKey,
                    'receipt_number' => $this->generateUniqueReceiptNumber(),
                    'student_invoice_id' => $lockedInvoice->id,
                    'student_id' => $lockedInvoice->student_id,
                    'amount' => $amount,
                    'payment_method' => (string) ($data['payment_method'] ?? 'tunai'),
                    'channel' => $gatewayMeta['channel'],
                    'gateway_code' => $gatewayMeta['gateway_code'],
                    'gateway_transaction_id' => $gatewayMeta['gateway_transaction_id'],
                    'gateway_payload' => $gatewayMeta['gateway_payload'],
                    'reference_number' => $data['reference_number'] ?? null,
                    'paid_at' => $data['paid_at'] ?? now(),
                    'received_by' => $actor->id,
                    'status' => PaymentTransaction::STATUS_VALID,
                    'notes' => $data['notes'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                if ($bankKey === null || ! str_contains($exception->getMessage(), 'bank_reference_key')) {
                    throw $exception;
                }
                throw ValidationException::withMessages(['reference_number' => 'Referensi mutasi bank ini sudah tercatat.']);
            }

            $this->recalculateInvoiceTotals($lockedInvoice, $actor->id);

            $this->auditLogService->record(
                event: 'finance.payment_recorded',
                module: 'finance',
                description: "Mencatat pembayaran {$payment->receipt_number} untuk {$lockedInvoice->invoice_number} sebesar Rp".number_format($amount, 0, ',', '.').'.',
                actor: $actor,
                auditableType: PaymentTransaction::class,
                auditableId: $payment->public_id,
                newValues: [
                    'receipt_number' => $payment->receipt_number,
                    'invoice_number' => $lockedInvoice->invoice_number,
                    'amount' => $amount,
                    'payment_method' => $payment->payment_method,
                    'invoice_status' => $lockedInvoice->fresh()?->status,
                ],
            );

            return $payment;
        });
    }

    public function voidPayment(PaymentTransaction $payment, string $reason, User $actor): PaymentTransaction
    {
        return DB::transaction(function () use ($payment, $reason, $actor): PaymentTransaction {
            /** @var PaymentTransaction $lockedPayment */
            $lockedPayment = PaymentTransaction::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->status === PaymentTransaction::STATUS_VOIDED) {
                throw ValidationException::withMessages([
                    'void_reason' => 'Transaksi pembayaran ini sudah berstatus Dibatalkan.',
                ]);
            }

            /** @var StudentInvoice $lockedInvoice */
            $lockedInvoice = StudentInvoice::query()->lockForUpdate()->findOrFail($lockedPayment->student_invoice_id);

            $oldStatus = $lockedPayment->status;

            $lockedPayment->update([
                'status' => PaymentTransaction::STATUS_VOIDED,
                'void_reason' => trim($reason),
                'voided_by' => $actor->id,
                'voided_at' => now(),
            ]);

            $this->recalculateInvoiceTotals($lockedInvoice, $actor->id);

            $this->auditLogService->record(
                event: 'finance.payment_voided',
                module: 'finance',
                description: "Membatalkan (void) kuitansi {$lockedPayment->receipt_number} karena: {$reason}",
                actor: $actor,
                auditableType: PaymentTransaction::class,
                auditableId: $lockedPayment->public_id,
                oldValues: ['status' => $oldStatus, 'amount' => (float) $lockedPayment->amount],
                newValues: [
                    'status' => PaymentTransaction::STATUS_VOIDED,
                    'void_reason' => trim($reason),
                    'invoice_paid_amount' => (float) $lockedInvoice->fresh()?->paid_amount,
                    'invoice_status' => $lockedInvoice->fresh()?->status,
                ],
            );

            return $lockedPayment->fresh();
        });
    }

    public function voidInvoice(StudentInvoice $invoice, string $reason, User $actor): StudentInvoice
    {
        return DB::transaction(function () use ($invoice, $reason, $actor): StudentInvoice {
            /** @var StudentInvoice $lockedInvoice */
            $lockedInvoice = StudentInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($lockedInvoice->status === StudentInvoice::STATUS_VOID) {
                throw ValidationException::withMessages([
                    'void_reason' => 'Tagihan ini sudah berstatus Dibatalkan.',
                ]);
            }

            $hasValidPayments = $lockedInvoice->payments()
                ->where('status', PaymentTransaction::STATUS_VALID)
                ->exists();

            if ($hasValidPayments) {
                throw ValidationException::withMessages([
                    'void_reason' => 'Tagihan yang masih memiliki pembayaran sah harus dibatalkan kuitansinya terlebih dahulu.',
                ]);
            }

            $oldStatus = $lockedInvoice->status;

            $lockedInvoice->update([
                'status' => StudentInvoice::STATUS_VOID,
                'void_reason' => trim($reason),
                'voided_by' => $actor->id,
                'voided_at' => now(),
                'updated_by' => $actor->id,
            ]);

            $this->auditLogService->record(
                event: 'finance.invoice_voided',
                module: 'finance',
                description: "Membatalkan (void) tagihan {$lockedInvoice->invoice_number} karena: {$reason}",
                actor: $actor,
                auditableType: StudentInvoice::class,
                auditableId: $lockedInvoice->public_id,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => StudentInvoice::STATUS_VOID, 'void_reason' => trim($reason)],
            );

            return $lockedInvoice->fresh();
        });
    }

    private function recalculateInvoiceTotals(StudentInvoice $invoice, int $actorId): void
    {
        $paidTotal = round((float) PaymentTransaction::query()
            ->where('student_invoice_id', $invoice->id)
            ->where('status', PaymentTransaction::STATUS_VALID)
            ->sum('amount'), 2);

        $net = round((float) $invoice->net_amount, 2);

        $status = match (true) {
            $invoice->status === StudentInvoice::STATUS_VOID => StudentInvoice::STATUS_VOID,
            $paidTotal >= $net => StudentInvoice::STATUS_PAID,
            $paidTotal > 0 => StudentInvoice::STATUS_PARTIAL,
            default => StudentInvoice::STATUS_UNPAID,
        };

        $invoice->update([
            'paid_amount' => $paidTotal,
            'status' => $status,
            'updated_by' => $actorId,
        ]);
    }

    private function generateUniqueInvoiceNumber(): string
    {
        do {
            $candidate = 'INV-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (StudentInvoice::query()->withTrashed()->where('invoice_number', $candidate)->exists());

        return $candidate;
    }

    private function generateUniqueReceiptNumber(): string
    {
        do {
            $candidate = 'KWT-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (PaymentTransaction::query()->where('receipt_number', $candidate)->exists());

        return $candidate;
    }
}
