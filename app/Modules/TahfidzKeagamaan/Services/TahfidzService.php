<?php

namespace App\Modules\TahfidzKeagamaan\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use App\Modules\TahfidzKeagamaan\Models\ReligiousActivity;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;

/**
 * Logs student Qur'an memorization (Ziyadah & Murojaah) and pondok religious activities with audit trails.
 */
class TahfidzService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordHafalan(array $data, User $actor): TahfidzRecord
    {
        $record = TahfidzRecord::query()->create([
            'student_id' => (int) $data['student_id'],
            'mentor_user_id' => $actor->id,
            'record_date' => $data['record_date'],
            'record_type' => (string) $data['record_type'],
            'juz_number' => (int) $data['juz_number'],
            'surah_name' => trim((string) $data['surah_name']),
            'ayah_start' => (int) $data['ayah_start'],
            'ayah_end' => (int) $data['ayah_end'],
            'quality_grade' => (string) $data['quality_grade'],
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $record->loadMissing('student');

        $this->auditLogService->record(
            event: 'tahfidz.record_logged',
            module: 'tahfidz',
            description: "Mencatat {$record->record_type} {$record->student?->full_name}: Juz {$record->juz_number} {$record->surah_name} ({$record->ayah_start}-{$record->ayah_end}) [{$record->quality_grade}].",
            actor: $actor,
            auditableType: TahfidzRecord::class,
            auditableId: $record->public_id,
            newValues: $record->only(['student_id', 'record_type', 'juz_number', 'surah_name', 'ayah_start', 'ayah_end', 'quality_grade']),
        );

        return $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordActivity(array $data, User $actor): ReligiousActivity
    {
        $activity = ReligiousActivity::query()->create([
            'title' => trim((string) $data['title']),
            'activity_type' => (string) $data['activity_type'],
            'activity_date' => $data['activity_date'],
            'location' => $data['location'] ?? null,
            'education_unit_id' => $data['education_unit_id'] ?? null,
            'dormitory_building_id' => $data['dormitory_building_id'] ?? null,
            'participant_count' => (int) $data['participant_count'],
            'summary' => $data['summary'] ?? null,
            'recorded_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'tahfidz.activity_logged',
            module: 'tahfidz',
            description: "Mencatat kegiatan keagamaan {$activity->title} ({$activity->participant_count} peserta).",
            actor: $actor,
            auditableType: ReligiousActivity::class,
            auditableId: $activity->public_id,
            newValues: $activity->only(['title', 'activity_type', 'activity_date', 'participant_count']),
        );

        return $activity;
    }

    /**
     * @return array{total_records: int, ziyadah_count: int, murojaah_count: int, distinct_juz_ziyadah: int}
     */
    public function summarizeForStudent(Student $student): array
    {
        $base = TahfidzRecord::query()->where('student_id', $student->id);

        return [
            'total_records' => (clone $base)->count(),
            'ziyadah_count' => (clone $base)->where('record_type', 'ziyadah')->count(),
            'murojaah_count' => (clone $base)->where('record_type', 'murojaah')->count(),
            'distinct_juz_ziyadah' => (clone $base)->where('record_type', 'ziyadah')->distinct('juz_number')->count('juz_number'),
        ];
    }
}
