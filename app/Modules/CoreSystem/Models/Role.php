<?php

namespace App\Modules\CoreSystem\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Institutional role assigned to users and mapped to module permissions.
 */
class Role extends Model
{
    public const PORTAL_ROLES = ['santri', 'wali-santri'];

    public const PORTAL_PERMISSIONS = [
        'dashboard.view', 'portal.students.view', 'portal.documents.view',
        'portal.enrollments.view', 'portal.schedules.view', 'portal.schedules.export',
        'portal.report-cards.view', 'portal.report-cards.export', 'portal.operational.view',
    ];

    public function isPortalRole(): bool
    {
        return in_array($this->slug, self::PORTAL_ROLES, true);
    }

    protected $table = 'roles';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'description',
        'is_system',
        'is_super_admin',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'is_super_admin' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'permission_role', 'role_id', 'permission_id')
            ->withPivot('created_at');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'role_user', 'role_id', 'user_id')
            ->withPivot('created_at');
    }
}
