<?php

namespace App\Modules\SystemSettingsAudit\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class UploadProtection
{
    public function __construct(
        private readonly ClamScanner $scanner,
        private readonly AuditLogService $audit,
    ) {
    }

    public function inspect(string $bytes, string $category): void
    {
        $result = $this->scanner->scan($bytes);
        if ($result === ClamScanner::CLEAN) {
            return;
        }

        $blocked = $result === ClamScanner::INFECTED;
        $record = fn () => $this->audit->record(
            event: $blocked ? 'upload.blocked' : 'upload.unscanned',
            module: 'security',
            description: $blocked ? 'Antivirus menolak unggahan.' : 'Antivirus tidak tersedia. Unggahan belum dipindai.',
            newValues: ['category' => $category],
        );
        if ($blocked && DB::transactionLevel() > 0) {
            // A rejected upload rolls back its enclosing settings update.
            DB::afterRollBack($record);
        }
        $record();
        if ($blocked) {
            throw new InvalidArgumentException('Unggahan ditolak oleh antivirus. Periksa berkas Anda.');
        }
    }
}
