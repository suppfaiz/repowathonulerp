<?php

namespace App\Modules\ManajemenAkademik\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Generates and protects immutable ULID public identifiers for route model binding.
 */
trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(function ($model): void {
            if (empty($model->public_id)) {
                $model->public_id = (string) Str::ulid();
            }
        });

        static::updating(function ($model): void {
            if ($model->isDirty('public_id')) {
                $model->public_id = (string) $model->getOriginal('public_id');
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
