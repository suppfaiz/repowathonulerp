<?php

namespace App\Modules\SystemSettingsAudit\Models;

use App\Modules\CoreSystem\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only immutable audit log entry. Updates and deletes are blocked.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'audit_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_ip',
        'user_agent',
        'event',
        'module',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'description',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (AuditLog $log): void {
            if ($log->created_at === null) {
                $log->created_at = now();
            }
        });

        static::updating(function (): void {
            throw new LogicException('Audit logs are immutable and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Audit logs are immutable and cannot be deleted.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
