<?php

namespace App\Modules\PpdbOnline\Services\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Shared optimistic concurrency guard for PPDB wave and committee status updates.
 */
trait ChecksConcurrency
{
    protected function assertFreshTimestamp(Model $lockedModel, ?string $expectedUpdatedAt, string $entityLabel = 'Data PPDB'): void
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
