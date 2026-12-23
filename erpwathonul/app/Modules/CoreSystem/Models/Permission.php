<?php

namespace App\Modules\CoreSystem\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Atomic module-scoped capability assigned to roles.
 */
class Permission extends Model
{
    protected $table = 'permissions';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'module',
        'name',
        'description',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'permission_role', 'permission_id', 'role_id')
            ->withPivot('created_at');
    }
}
