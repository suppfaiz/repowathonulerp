<?php

namespace App\Modules\KeuanganPondok\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Payment receipt record supporting manual Bendahara cashiering and future gateway callbacks.
 */
class PaymentTransaction extends Model
{
    use HasPublicId;

    protected $table = 'payment_transactions';

    public const PAYMENT_METHODS = ['tunai', 'transfer_manual', 'virtual_account', 'qris', 'gateway_other'];

    public const CHANNELS = ['manual_cashier', 'payment_gateway'];

    public const STATUS_VALID = 'valid';

    public const STATUS_VOIDED = 'voided';

    public const STATUSES = [self::STATUS_VALID, self::STATUS_VOIDED];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'receipt_number',
        'student_invoice_id',
        'student_id',
        'amount',
        'payment_method',
        'channel',
        'gateway_code',
        'gateway_transaction_id',
        'gateway_payload',
        'reference_number',
        'bank_reference_key',
        'paid_at',
        'received_by',
        'status',
        'void_reason',
        'voided_by',
        'voided_at',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'gateway_payload' => 'array',
            'paid_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VALID => 'Sah',
            self::STATUS_VOIDED => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(StudentInvoice::class, 'student_invoice_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
