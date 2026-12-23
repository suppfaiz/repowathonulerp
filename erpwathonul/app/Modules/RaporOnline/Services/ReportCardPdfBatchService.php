<?php

namespace App\Modules\RaporOnline\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\ReportCardPdfBatch;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Generates classroom PDF report card ZIP archives in small cPanel-safe HTTP chunks.
 */
class ReportCardPdfBatchService
{
    public function __construct(
        private readonly ReportCardPdfService $pdfService,
        private readonly AuditLogService $auditLogService,
    ) {
    }

    public function startBatch(Classroom $classroom, Semester $semester, int $chunkSize, User $actor): ReportCardPdfBatch
    {
        $this->pruneExpiredBatches(7);

        $chunkSize = max(1, min(10, $chunkSize));

        $totalCount = ReportCard::query()
            ->where('classroom_id', $classroom->id)
            ->where('semester_id', $semester->id)
            ->finalizedOrPublished()
            ->count();

        if ($totalCount === 0) {
            throw ValidationException::withMessages([
                'classroom_id' => 'Belum ada rapor berstatus Finalisasi atau Publikasi di rombel & semester ini untuk dicetak massal.',
            ]);
        }

        $batch = ReportCardPdfBatch::query()->create([
            'classroom_id' => $classroom->id,
            'semester_id' => $semester->id,
            'requested_by' => $actor->id,
            'status' => ReportCardPdfBatch::STATUS_PENDING,
            'chunk_size' => $chunkSize,
            'total_count' => $totalCount,
            'processed_count' => 0,
            'last_processed_report_card_id' => 0,
        ]);

        $relativePath = "report-cards/batches/{$batch->public_id}.zip";
        $batch->update(['archive_path' => $relativePath]);

        $this->auditLogService->record(
            event: 'report_card_batch.started',
            module: 'report-cards',
            description: "Memulai cetak massal PDF rapor chunked untuk kelas {$classroom->name} ({$totalCount} santri, chunk {$chunkSize})",
            actor: $actor,
            auditableType: ReportCardPdfBatch::class,
            auditableId: (string) $batch->id,
            newValues: ['total_count' => $totalCount, 'chunk_size' => $chunkSize],
        );

        return $batch->fresh(['classroom', 'semester']);
    }

    public function processNextChunk(ReportCardPdfBatch $batch, User $actor): ReportCardPdfBatch
    {
        if ($batch->status === ReportCardPdfBatch::STATUS_COMPLETED) {
            return $batch;
        }

        $nextCards = ReportCard::query()
            ->with('student')
            ->where('classroom_id', $batch->classroom_id)
            ->where('semester_id', $batch->semester_id)
            ->finalizedOrPublished()
            ->where('id', '>', $batch->last_processed_report_card_id)
            ->orderBy('id')
            ->limit($batch->chunk_size)
            ->get();

        if ($nextCards->isEmpty()) {
            return $this->finalizeBatch($batch, $actor);
        }

        Storage::disk('local')->makeDirectory('report-cards/batches');
        $relativePath = $batch->archive_path ?: "report-cards/batches/{$batch->public_id}.zip";
        $absoluteZipPath = Storage::disk('local')->path($relativePath);

        $zip = new ZipArchive();
        $openResult = $zip->open($absoluteZipPath, ZipArchive::CREATE);
        if ($openResult !== true) {
            $batch->update([
                'status' => ReportCardPdfBatch::STATUS_FAILED,
                'error_message' => "Gagal membuka arsip ZIP batch (kode {$openResult}).",
            ]);

            throw ValidationException::withMessages(['batch' => 'Gagal menulis berkas ZIP batch pada penyimpanan privat.']);
        }

        $lastProcessedId = (int) $batch->last_processed_report_card_id;
        foreach ($nextCards as $card) {
            $binary = $this->pdfService->renderPdfBinary($card);
            $safeSlug = Str::slug((string) ($card->student?->full_name ?? 'santri'));
            $safeNis = preg_replace('/[^A-Za-z0-9\-]/', '', (string) ($card->student?->nis ?? $card->id));
            $entryName = "rapor-{$safeNis}-{$safeSlug}-{$card->id}.pdf";

            $zip->addFromString($entryName, $binary);
            $lastProcessedId = (int) $card->id;
        }

        $zip->close();

        return DB::transaction(function () use ($batch, $nextCards, $lastProcessedId, $relativePath, $actor): ReportCardPdfBatch {
            /** @var ReportCardPdfBatch $locked */
            $locked = ReportCardPdfBatch::query()->whereKey($batch->id)->lockForUpdate()->firstOrFail();

            $newProcessedCount = min($locked->total_count, $locked->processed_count + $nextCards->count());
            $remaining = ReportCard::query()
                ->where('classroom_id', $locked->classroom_id)
                ->where('semester_id', $locked->semester_id)
                ->finalizedOrPublished()
                ->where('id', '>', $lastProcessedId)
                ->exists();

            $locked->update([
                'archive_path' => $relativePath,
                'processed_count' => $newProcessedCount,
                'last_processed_report_card_id' => $lastProcessedId,
                'status' => $remaining ? ReportCardPdfBatch::STATUS_PROCESSING : ReportCardPdfBatch::STATUS_COMPLETED,
                'completed_at' => $remaining ? null : now(),
            ]);

            if (! $remaining) {
                $this->auditLogService->record(
                    event: 'report_card_batch.completed',
                    module: 'report-cards',
                    description: "Menyelesaikan batch cetak massal PDF #{$locked->id} ({$newProcessedCount} file)",
                    actor: $actor,
                    auditableType: ReportCardPdfBatch::class,
                    auditableId: (string) $locked->id,
                );
            }

            return $locked->fresh(['classroom', 'semester']);
        });
    }

    public function downloadArchive(ReportCardPdfBatch $batch, User $actor): BinaryFileResponse
    {
        if ($batch->status !== ReportCardPdfBatch::STATUS_COMPLETED || ! $batch->archive_path) {
            throw ValidationException::withMessages(['batch' => 'Arsip ZIP batch belum selesai diproses.']);
        }

        $absolutePath = Storage::disk('local')->path($batch->archive_path);
        if (! is_file($absolutePath)) {
            throw ValidationException::withMessages(['batch' => 'Berkas arsip ZIP sudah dibersihkan atau tidak ditemukan.']);
        }

        $this->auditLogService->record(
            event: 'report_card_batch.downloaded',
            module: 'report-cards',
            description: "Mengunduh arsip ZIP cetak massal rapor kelas {$batch->classroom?->name}",
            actor: $actor,
            auditableType: ReportCardPdfBatch::class,
            auditableId: (string) $batch->id,
        );

        $safeClass = Str::slug((string) ($batch->classroom?->code ?? 'kelas'));

        return response()->download($absolutePath, "rapor-kelas-{$safeClass}-{$batch->public_id}.zip", [
            'Content-Type' => 'application/zip',
        ]);
    }

    public function pruneExpiredBatches(int $days = 7): int
    {
        $expired = ReportCardPdfBatch::query()
            ->where('created_at', '<', now()->subDays($days))
            ->whereNotNull('archive_path')
            ->get();

        $deleted = 0;
        foreach ($expired as $batch) {
            if ($batch->archive_path && Storage::disk('local')->exists($batch->archive_path)) {
                Storage::disk('local')->delete($batch->archive_path);
                $deleted++;
            }
            $batch->update(['archive_path' => null]);
        }

        return $deleted;
    }

    private function finalizeBatch(ReportCardPdfBatch $batch, User $actor): ReportCardPdfBatch
    {
        $batch->update([
            'status' => ReportCardPdfBatch::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        $this->auditLogService->record(
            event: 'report_card_batch.completed',
            module: 'report-cards',
            description: "Menyelesaikan batch cetak massal PDF #{$batch->id}",
            actor: $actor,
            auditableType: ReportCardPdfBatch::class,
            auditableId: (string) $batch->id,
        );

        return $batch->fresh(['classroom', 'semester']);
    }
}
