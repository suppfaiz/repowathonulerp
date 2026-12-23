<?php

namespace App\Modules\SystemSettingsAudit\Models;

use App\Modules\CoreSystem\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historical execution record for automated and manual shared-hosting backups.
 */
class BackupLog extends Model
{
    public $timestamps = false;

    protected $table = 'backup_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'triggered_by',
        'trigger_type',
        'scope',
        'disk',
        'file_path',
        'file_size_bytes',
        'status',
        'message',
        'expires_at',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'file_size_bytes' => 'integer',
            'expires_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
