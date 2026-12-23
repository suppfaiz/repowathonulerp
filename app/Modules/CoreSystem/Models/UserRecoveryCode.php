<?php

namespace App\Modules\CoreSystem\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Single-use hashed recovery code for TOTP MFA account recovery.
 */
class UserRecoveryCode extends Model
{
    protected $table = 'user_recovery_codes';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'code_hash',
        'used_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'code_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
