<?php

namespace App\Modules\KeuanganPondok\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Student fee invoice with scholarship discount, paid balance, and gateway-ready reference.
 */
class StudentInvoice extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'student_invoices';

    public const STATUS_UNPAID = 'unpaid';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_PAID = 'paid';

    public const STATUS_VOID = 'void';

    public const STATUSES = [
        self::STATUS_UNPAID,
        self::STATUS_PARTIAL,
        self::STATUS_PAID,
        self::STATUS_VOID,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'invoice_number',
        'student_id',
        'fee_type_id',
        'academic_year_id',
        'billing_period',
        'due_date',
        'gross_amount',
        'discount_amount',
        'discount_note',
        'net_amount',
        'paid_amount',
        'status',
        'external_reference',
        'notes',
        'void_reason',
        'voided_by',
        'voided_at',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'gross_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function getRemainingBalanceAttribute(): float
    {
        if ($this->status === self::STATUS_VOID) {
            return 0.0;
        }

        return round(max(0.0, (float) $this->net_amount - (float) $this->paid_amount), 2);
    }

    public function getIsOverdueAttribute(): bool
    {
        return in_array($this->status, [self::STATUS_UNPAID, self::STATUS_PARTIAL], true)
            && $this->due_date !== null
            && $this->due_date->lt(today())
            && $this->remaining_balance > 0;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_UNPAID => 'Belum Lunas',
            self::STATUS_PARTIAL => 'Sebagian Terbayar',
            self::STATUS_PAID => 'Lunas',
            self::STATUS_VOID => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query
            ->whereIn('status', [self::STATUS_UNPAID, self::STATUS_PARTIAL])
            ->whereDate('due_date', '<', today())
            ->whereColumn('paid_amount', '<', 'net_amount');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class, 'fee_type_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }

    public function latestTransfer(): HasOne
    {
        return $this->hasOne(TransferSubmission::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class, 'student_invoice_id')->latest('paid_at');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
