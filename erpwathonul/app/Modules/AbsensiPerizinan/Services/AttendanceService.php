<?php

namespace App\Modules\AbsensiPerizinan\Services;

use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\CoreSystem\Models\User;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records deduplicated daily or session student attendance with immutable edit audit trails.
 */
class AttendanceService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * Upsert attendance batch without creating duplicate (student_id, attendance_date, session_type, scope_key) rows.
     *
     * @param  list<array{student_id: int, status: string, notes?: ?string}>  $records
     */
    public function saveBatch(
        string $attendanceDate,
        string $sessionType,
        string $scopeKey,
        array $records,
        User $actor,
    ): int {
        return DB::transaction(function () use ($attendanceDate, $sessionType, $scopeKey, $records, $actor): int {
            $normalizedDate = Carbon::parse($attendanceDate)->toDateString();
            $normalizedScope = trim($scopeKey) !== '' ? trim($scopeKey) : 'pondok';
            $count = 0;

            foreach ($records as $row) {
                $existing = StudentAttendance::query()
                    ->where('student_id', (int) $row['student_id'])
                    ->whereDate('attendance_date', $normalizedDate)
                    ->where('session_type', $sessionType)
                    ->where('scope_key', $normalizedScope)
                    ->first();

                $oldStatus = $existing?->status;

                if ($existing) {
                    $existing->update([
                        'status' => (string) $row['status'],
                        'notes' => $row['notes'] ?? null,
                        'recorded_by' => $actor->id,
                    ]);
                    $attendance = $existing;
                } else {
                    $attendance = StudentAttendance::query()->create([
                        'student_id' => (int) $row['student_id'],
                        'attendance_date' => $normalizedDate,
                        'session_type' => $sessionType,
                        'scope_key' => $normalizedScope,
                        'status' => (string) $row['status'],
                        'notes' => $row['notes'] ?? null,
                        'recorded_by' => $actor->id,
                    ]);
                }

                if ($existing && $oldStatus !== $attendance->status) {
                    $this->auditLogService->record(
                        event: 'attendance.status_updated',
                        module: 'attendance',
                        description: "Mengubah absensi {$normalizedDate} ({$sessionType}/{$normalizedScope}) santri #{$attendance->student_id} dari {$oldStatus} ke {$attendance->status}.",
                        actor: $actor,
                        auditableType: StudentAttendance::class,
                        auditableId: $attendance->public_id,
                        oldValues: ['status' => $oldStatus],
                        newValues: ['status' => $attendance->status],
                    );
                }

                $count++;
            }

            $this->auditLogService->record(
                event: 'attendance.batch_recorded',
                module: 'attendance',
                description: "Menyimpan {$count} catatan absensi {$sessionType} ({$normalizedScope}) tanggal {$normalizedDate}.",
                actor: $actor,
                newValues: ['date' => $normalizedDate, 'session_type' => $sessionType, 'scope_key' => $normalizedScope, 'count' => $count],
            );

            return $count;
        });
    }
}
