<?php

namespace App\Modules\ManajemenAsrama\Services;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Manages pesantren dormitory buildings, rooms, and gender/capacity-enforced student placements.
 */
class DormitoryService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBuilding(array $data, User $actor): DormitoryBuilding
    {
        $building = DormitoryBuilding::query()->create([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'gender_policy' => (string) $data['gender_policy'],
            'supervisor_staff_id' => $data['supervisor_staff_id'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'dormitory.building_created',
            module: 'dormitory',
            description: "Menambahkan gedung asrama {$building->code} ({$building->name}, {$building->gender_policy}).",
            actor: $actor,
            auditableType: DormitoryBuilding::class,
            auditableId: $building->public_id,
            newValues: $building->only(['code', 'name', 'gender_policy', 'is_active']),
        );

        return $building;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateBuilding(DormitoryBuilding $building, array $data, User $actor): DormitoryBuilding
    {
        $old = $building->only(['code', 'name', 'gender_policy', 'supervisor_staff_id', 'is_active']);

        if ($old['gender_policy'] !== $data['gender_policy']) {
            $hasActiveResidents = DormitoryPlacement::query()
                ->where('status', DormitoryPlacement::STATUS_ACTIVE)
                ->whereHas('room', fn ($q) => $q->where('dormitory_building_id', $building->id))
                ->exists();

            if ($hasActiveResidents) {
                throw ValidationException::withMessages([
                    'gender_policy' => 'Kebijakan gender gedung tidak dapat diubah selama masih memiliki penghuni aktif.',
                ]);
            }
        }

        $building->update([
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'gender_policy' => (string) $data['gender_policy'],
            'supervisor_staff_id' => $data['supervisor_staff_id'] ?? null,
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'updated_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'dormitory.building_updated',
            module: 'dormitory',
            description: "Memperbarui gedung asrama {$building->code} ({$building->name}).",
            actor: $actor,
            auditableType: DormitoryBuilding::class,
            auditableId: $building->public_id,
            oldValues: $old,
            newValues: $building->only(['code', 'name', 'gender_policy', 'supervisor_staff_id', 'is_active']),
        );

        return $building;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createRoom(array $data, User $actor): DormitoryRoom
    {
        $room = DormitoryRoom::query()->create([
            'dormitory_building_id' => (int) $data['dormitory_building_id'],
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'floor' => $data['floor'] ?? null,
            'capacity' => (int) $data['capacity'],
            'musyrif_staff_id' => $data['musyrif_staff_id'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'dormitory.room_created',
            module: 'dormitory',
            description: "Menambahkan kamar asrama {$room->code} ({$room->name}, kapasitas {$room->capacity}).",
            actor: $actor,
            auditableType: DormitoryRoom::class,
            auditableId: $room->public_id,
            newValues: $room->only(['dormitory_building_id', 'code', 'name', 'capacity', 'musyrif_staff_id']),
        );

        return $room;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRoom(DormitoryRoom $room, array $data, User $actor): DormitoryRoom
    {
        $old = $room->only(['dormitory_building_id', 'code', 'name', 'capacity', 'musyrif_staff_id', 'is_active']);
        $activeCount = $room->activePlacements()->count();

        if ((int) $data['capacity'] < $activeCount) {
            throw ValidationException::withMessages([
                'capacity' => "Kapasitas kamar tidak boleh lebih kecil dari penghuni aktif saat ini ({$activeCount} santri).",
            ]);
        }

        $room->update([
            'dormitory_building_id' => (int) $data['dormitory_building_id'],
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'floor' => $data['floor'] ?? null,
            'capacity' => (int) $data['capacity'],
            'musyrif_staff_id' => $data['musyrif_staff_id'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'notes' => $data['notes'] ?? null,
            'updated_by' => $actor->id,
        ]);

        $this->auditLogService->record(
            event: 'dormitory.room_updated',
            module: 'dormitory',
            description: "Memperbarui kamar asrama {$room->code} ({$room->name}).",
            actor: $actor,
            auditableType: DormitoryRoom::class,
            auditableId: $room->public_id,
            oldValues: $old,
            newValues: $room->only(['dormitory_building_id', 'code', 'name', 'capacity', 'musyrif_staff_id', 'is_active']),
        );

        return $room;
    }

    /**
     * Atomically validate gender policy & room capacity and place or transfer a student.
     */
    public function placeStudent(
        Student $student,
        DormitoryRoom $room,
        User $actor,
        ?string $startedAt = null,
        ?string $notes = null,
    ): DormitoryPlacement {
        return DB::transaction(function () use ($student, $room, $actor, $startedAt, $notes): DormitoryPlacement {
            /** @var DormitoryRoom $lockedRoom */
            $lockedRoom = DormitoryRoom::query()
                ->with('building')
                ->lockForUpdate()
                ->findOrFail($room->id);

            $building = $lockedRoom->building;

            if (! $building || ! $building->is_active || ! $lockedRoom->is_active) {
                throw ValidationException::withMessages([
                    'dormitory_room_id' => 'Gedung atau kamar asrama tujuan sedang tidak aktif.',
                ]);
            }

            if ($student->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'student_id' => 'Hanya santri berstatus aktif yang dapat ditempatkan di kamar asrama.',
                ]);
            }

            $expectedStudentGender = $building->gender_policy === 'putra' ? 'L' : 'P';
            if ($student->gender !== $expectedStudentGender) {
                $policyLabel = ucfirst($building->gender_policy);
                throw ValidationException::withMessages([
                    'dormitory_room_id' => "Kebijakan gender asrama {$policyLabel} menolak penempatan santri {$student->full_name}.",
                ]);
            }

            $existingActive = DormitoryPlacement::query()
                ->where('student_id', $student->id)
                ->where('status', DormitoryPlacement::STATUS_ACTIVE)
                ->lockForUpdate()
                ->first();

            if ($existingActive && (int) $existingActive->dormitory_room_id === (int) $lockedRoom->id) {
                throw ValidationException::withMessages([
                    'dormitory_room_id' => 'Santri tersebut sudah aktif menempati kamar ini.',
                ]);
            }

            $activeOccupants = DormitoryPlacement::query()
                ->where('dormitory_room_id', $lockedRoom->id)
                ->where('status', DormitoryPlacement::STATUS_ACTIVE)
                ->count();

            if ($activeOccupants >= (int) $lockedRoom->capacity) {
                throw ValidationException::withMessages([
                    'dormitory_room_id' => "Kapasitas kamar {$lockedRoom->name} sudah penuh ({$activeOccupants}/{$lockedRoom->capacity}).",
                ]);
            }

            $effectiveDate = $startedAt ? Carbon::parse($startedAt)->toDateString() : now()->toDateString();

            if ($existingActive) {
                $existingActive->update([
                    'status' => DormitoryPlacement::STATUS_MOVED,
                    'ended_at' => $effectiveDate,
                    'updated_by' => $actor->id,
                ]);
            }

            $placement = DormitoryPlacement::query()->create([
                'student_id' => $student->id,
                'dormitory_room_id' => $lockedRoom->id,
                'status' => DormitoryPlacement::STATUS_ACTIVE,
                'started_at' => $effectiveDate,
                'notes' => $notes,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            $dormitoryLabel = "{$building->name} / {$lockedRoom->name}";
            $student->update(['current_dormitory_label' => $dormitoryLabel]);

            $this->auditLogService->record(
                event: $existingActive ? 'dormitory.student_transferred' : 'dormitory.student_placed',
                module: 'dormitory',
                description: ($existingActive ? 'Memindahkan' : 'Menempatkan')." {$student->full_name} ke {$dormitoryLabel}.",
                actor: $actor,
                auditableType: DormitoryPlacement::class,
                auditableId: $placement->public_id,
                oldValues: $existingActive ? ['dormitory_room_id' => $existingActive->dormitory_room_id] : null,
                newValues: ['student_id' => $student->id, 'dormitory_room_id' => $lockedRoom->id, 'label' => $dormitoryLabel],
            );

            return $placement->fresh(['room.building', 'student']);
        });
    }

    public function closeActivePlacementsForStudent(Student $student, User $actor, ?string $reason = null): int
    {
        return DB::transaction(function () use ($student, $actor, $reason): int {
            $activePlacements = DormitoryPlacement::query()
                ->where('student_id', $student->id)
                ->where('status', DormitoryPlacement::STATUS_ACTIVE)
                ->lockForUpdate()
                ->get();

            foreach ($activePlacements as $placement) {
                $placement->update([
                    'status' => DormitoryPlacement::STATUS_COMPLETED,
                    'ended_at' => now()->toDateString(),
                    'notes' => $reason ? trim($reason) : $placement->notes,
                    'updated_by' => $actor->id,
                ]);
            }

            if ($activePlacements->isNotEmpty()) {
                $student->update(['current_dormitory_label' => null]);

                $this->auditLogService->record(
                    event: 'dormitory.placement_completed',
                    module: 'dormitory',
                    description: "Menutup penempatan asrama aktif untuk {$student->full_name}.",
                    actor: $actor,
                    auditableType: Student::class,
                    auditableId: $student->public_id,
                );
            }

            return $activePlacements->count();
        });
    }
}
