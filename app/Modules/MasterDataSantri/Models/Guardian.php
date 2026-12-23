<?php

namespace App\Modules\MasterDataSantri\Models;

use App\Modules\CoreSystem\Models\User;
use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Parent or guardian entity supporting multi-child student links and optional portal account.
 */
class Guardian extends Model
{
    /** @use HasFactory<GuardianFactory> */
    use HasFactory;
    use SoftDeletes;

    protected $table = 'guardians';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'public_id',
        'user_id',
        'full_name',
        'nik',
        'gender',
        'phone',
        'alternate_phone',
        'email',
        'occupation',
        'education_level',
        'monthly_income_range',
        'address_line',
        'city',
        'province',
        'postal_code',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Guardian $guardian): void {
            if (empty($guardian->public_id)) {
                $guardian->public_id = (string) Str::ulid();
            }
        });

        static::updating(function (Guardian $guardian): void {
            if ($guardian->isDirty('public_id')) {
                $guardian->public_id = (string) $guardian->getOriginal('public_id');
            }
        });
    }

    protected static function newFactory(): GuardianFactory
    {
        return GuardianFactory::new();
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'student_guardians', 'guardian_id', 'student_id')
            ->withPivot([
                'id',
                'relationship_type',
                'is_primary_contact',
                'is_financial_responsible',
                'lives_with_guardian',
            ])
            ->withTimestamps();
    }
}
