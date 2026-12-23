<?php

namespace App\Modules\KeuanganPondok\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransferSubmission extends Model
{
    use HasPublicId;

    protected $fillable = [
        'student_invoice_id', 'submitted_by', 'amount', 'transfer_date', 'sender_name',
        'sender_reference', 'destination', 'proof_path', 'status', 'pending_slot',
        'reviewed_by', 'reviewed_at', 'rejection_reason', 'payment_transaction_id',
    ];

    protected $hidden = ['proof_path'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2', 'transfer_date' => 'date',
            'destination' => 'array', 'reviewed_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(StudentInvoice::class, 'student_invoice_id')->withTrashed();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
