<?php

namespace App\Modules\SystemSettingsAudit\Models;

use App\Modules\CoreSystem\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Institutional and operational configuration record grouped by domain.
 */
class Setting extends Model
{
    public const DEFAULT_SHORT_NAME = 'Wathonnul Quran';

    public const DEFAULT_NAME = 'Pondok Pesantren '.self::DEFAULT_SHORT_NAME;

    protected $table = 'settings';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'group',
        'key',
        'value',
        'value_type',
        'is_encrypted',
        'updated_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
