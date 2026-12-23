<?php

namespace App\Modules\RaporOnline\Services\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Shared optimistic concurrency guard for grading schemes, scores, and report card workflows.
 */
trait ChecksConcurrency
{
    protected function assertFreshTimestamp(Model $lockedModel, ?string $expectedUpdatedAt, string $entityLabel = 'Data'): void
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
