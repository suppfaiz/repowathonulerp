<?php

namespace App\Modules\SystemSettingsAudit\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Records immutable security and administrative audit events with secret scrubbing.
 */
class AuditLogService
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'two_factor_secret',
        'remember_token',
        'secret',
        'token',
        'code_hash',
        'email_code',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $event,
        string $module,
        string $description,
        ?User $actor = null,
        ?string $auditableType = null,
        ?string $auditableId = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        $resolvedActor = $actor ?? (Auth::user() instanceof User ? Auth::user() : null);
        $request = app()->bound('request') ? request() : null;

        return AuditLog::query()->create([
            'actor_id' => $resolvedActor?->id,
            'actor_name' => $resolvedActor?->name,
            'actor_ip' => $request?->ip(),
            'user_agent' => $request?->userAgent()
                ? Str::limit((string) $request->userAgent(), 500, '')
                : null,
            'event' => $event,
            'module' => $module,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $oldValues !== null ? $this->scrub($oldValues) : null,
            'new_values' => $newValues !== null ? $this->scrub($newValues) : null,
            'description' => Str::limit($description, 500, ''),
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function scrub(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if (in_array($normalizedKey, self::SENSITIVE_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';
                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->scrub($value) : $value;
        }

        return $sanitized;
    }
}
