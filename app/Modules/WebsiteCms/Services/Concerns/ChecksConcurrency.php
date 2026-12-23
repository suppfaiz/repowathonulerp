<?php

namespace App\Modules\WebsiteCms\Services\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Shared optimistic concurrency guard for CMS editorial updates.
 */
trait ChecksConcurrency
{
    protected function assertFreshTimestamp(Model $lockedModel, ?string $expectedUpdatedAt, string $entityLabel = 'Konten'): void
    {
        if (empty($expectedUpdatedAt)) {
            return;
        }

        $current = $lockedModel->getAttribute('updated_at')?->toIso8601String();

        if ($current !== null && $current !== $expectedUpdatedAt) {
            throw ValidationException::withMessages([
                'expected_updated_at' => "{$entityLabel} baru saja diperbarui oleh pengguna lain. Muat ulang halaman sebelum menyimpan.",
            ]);
        }
    }
}
