<?php

namespace App\Modules\KeuanganPondok\Models;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Concerns\HasPublicId;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Fee catalog component (Syahriah, Asrama, Konsumsi, Daftar Ulang, etc.).
 */
class FeeType extends Model
{
    use HasPublicId;
    use SoftDeletes;

    protected $table = 'fee_types';

    public const BILLING_CYCLES = ['bulanan', 'semester', 'tahunan', 'sekali'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'education_unit_id',
        'code',
        'name',
        'billing_cycle',
        'default_amount',
        'description',
        'is_active',
        'created_by',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function educationUnit(): BelongsTo
    {
        return $this->belongsTo(EducationUnit::class, 'education_unit_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(StudentInvoice::class, 'fee_type_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
