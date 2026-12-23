<?php

namespace App\Modules\SystemSettingsAudit\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Models\BackupLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Creates shared-hosting-safe compressed private backups of the database and private storage.
 */
class BackupService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly SettingService $settingService,
    ) {
    }

    public function runBackup(string $triggerType = 'manual', ?User $actor = null): BackupLog
    {
        $retentionDays = max(1, (int) $this->settingService->get('backup.retention_days', 14));

        $backupLog = BackupLog::query()->create([
            'triggered_by' => $actor?->id,
            'trigger_type' => $triggerType,
            'scope' => 'full',
            'disk' => 'local',
            'status' => 'running',
            'created_at' => now(),
        ]);

        $tempSqlPath = null;

        try {
            Storage::disk('local')->makeDirectory('backups');

            $archiveName = sprintf('backups/backup-%s-%s.zip', now()->format('Ymd-His'), strtolower((string) Str::ulid()));
            $archiveFullPath = Storage::disk('local')->path($archiveName);

            $tempSqlPath = sys_get_temp_dir().'/erp-db-'.Str::ulid().'.sql';
            $this->exportDatabaseToSqlFile($tempSqlPath);

            $zip = new ZipArchive();
            if ($zip->open($archiveFullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuat arsip ZIP backup.');
            }

            $zip->addFile($tempSqlPath, 'database.sql');
            $this->addPrivateFilesToZip($zip);
            $zip->close();

            $size = is_file($archiveFullPath) ? (int) filesize($archiveFullPath) : 0;

            $backupLog->update([
                'file_path' => $archiveName,
                'file_size_bytes' => $size,
                'status' => 'completed',
                'message' => 'Backup database dan berkas privat selesai.',
                'expires_at' => now()->addDays($retentionDays),
            ]);

            $this->pruneExpiredBackups();

            $this->auditLogService->record(
                event: 'backup.completed',
                module: 'backups',
                description: "Backup {$triggerType} selesai ({$archiveName})",
                actor: $actor,
                auditableType: BackupLog::class,
                auditableId: (string) $backupLog->id,
                newValues: ['file_path' => $archiveName, 'file_size_bytes' => $size],
            );
        } catch (Throwable $e) {
            $backupLog->update([
                'status' => 'failed',
                'message' => Str::limit($e->getMessage(), 1000, ''),
            ]);

            $this->auditLogService->record(
                event: 'backup.failed',
                module: 'backups',
                description: "Backup {$triggerType} gagal dijalankan",
                actor: $actor,
                auditableType: BackupLog::class,
                auditableId: (string) $backupLog->id,
                newValues: ['error' => Str::limit($e->getMessage(), 300, '')],
            );
        } finally {
            if ($tempSqlPath !== null && is_file($tempSqlPath)) {
                @unlink($tempSqlPath);
            }
        }

        return $backupLog->fresh();
    }

    public function pruneExpiredBackups(): int
    {
        $expired = BackupLog::query()
            ->where('status', 'completed')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->get();

        $count = 0;
        foreach ($expired as $log) {
            if ($log->file_path !== null && Storage::disk('local')->exists($log->file_path)) {
                Storage::disk('local')->delete($log->file_path);
            }

            $log->update(['status' => 'pruned']);
            $count++;
        }

        return $count;
    }

    private function exportDatabaseToSqlFile(string $sqlFilePath): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        $handle = fopen($sqlFilePath, 'wb');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat membuka berkas sementara SQL untuk backup.');
        }

        try {
            fwrite($handle, "-- ERP Pondok Pesantren Database Backup\n");
            fwrite($handle, '-- Generated at: '.now()->toIso8601String()."\n");
            fwrite($handle, "-- Driver: {$driver}\n\n");

            if ($driver === 'mysql') {
                fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");
                $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

                foreach ($tables as $table) {
                    $quotedTable = '`'.str_replace('`', '``', (string) $table).'`';
                    $createRow = $pdo->query("SHOW CREATE TABLE {$quotedTable}")->fetch(PDO::FETCH_NUM);
                    if (isset($createRow[1])) {
                        fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                        fwrite($handle, $createRow[1].";\n\n");
                    }

                    $this->streamTableRows($pdo, $handle, (string) $table, $quotedTable);
                }

                fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            } elseif ($driver === 'sqlite') {
                $tables = $pdo->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
                    ->fetchAll(PDO::FETCH_ASSOC);

                foreach ($tables as $tableMeta) {
                    $tableName = (string) $tableMeta['name'];
                    $quotedTable = '"'.str_replace('"', '""', $tableName).'"';
                    fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
                    fwrite($handle, $tableMeta['sql'].";\n\n");
                    $this->streamTableRows($pdo, $handle, $tableName, $quotedTable);
                }
            } else {
                throw new RuntimeException("Driver database {$driver} belum didukung untuk backup PDO.");
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param  resource  $handle
     */
    private function streamTableRows(PDO $pdo, $handle, string $rawTable, string $quotedTable): void
    {
        $statement = $pdo->query("SELECT * FROM {$quotedTable}");
        if ($statement === false) {
            return;
        }

        $batch = [];
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $values = [];
            foreach ($row as $value) {
                if ($value === null) {
                    $values[] = 'NULL';
                } elseif (is_int($value) || is_float($value)) {
                    $values[] = (string) $value;
                } else {
                    $values[] = $pdo->quote((string) $value);
                }
            }

            $batch[] = '('.implode(', ', $values).')';
            if (count($batch) >= 100) {
                fwrite($handle, "INSERT INTO {$quotedTable} VALUES ".implode(",\n", $batch).";\n");
                $batch = [];
            }
        }

        if ($batch !== []) {
            fwrite($handle, "INSERT INTO {$quotedTable} VALUES ".implode(",\n", $batch).";\n");
        }

        fwrite($handle, "\n");
    }

    private function addPrivateFilesToZip(ZipArchive $zip): void
    {
        $privateRoot = Storage::disk('local')->path('');
        if (! is_dir($privateRoot)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($privateRoot, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $fileInfo) {
            if (! $fileInfo->isFile()) {
                continue;
            }

            $fullPath = $fileInfo->getPathname();
            $relative = ltrim(str_replace('\\', '/', substr($fullPath, strlen($privateRoot))), '/');

            if (str_starts_with($relative, 'backups/') || basename($relative) === '.gitkeep') {
                continue;
            }

            $zip->addFile($fullPath, 'private-files/'.$relative);
        }
    }
}
