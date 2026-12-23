<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\ManajemenAsrama\Services\DormitoryService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DormitoryPlacementInvariantTest extends TestCase
{
    use RefreshDatabase;

    private DormitoryService $service;

    private User $actor;

    private EducationUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->service = app(DormitoryService::class);
        $this->actor = User::factory()->create();
        $this->unit = EducationUnit::query()->firstOrFail();
    }

    public function test_it_rejects_gender_mismatch_and_capacity_overflow_and_syncs_label_on_transfer(): void
    {
        $putraBuilding = DormitoryBuilding::query()->create([
            'code' => 'GD-UNIT-PA',
            'name' => 'Asrama Putra Umar',
            'gender_policy' => 'putra',
        ]);

        $room1 = DormitoryRoom::query()->create([
            'dormitory_building_id' => $putraBuilding->id,
            'code' => 'KM-UNIT-01',
            'name' => 'Umar-01',
            'capacity' => 1,
        ]);

        $room2 = DormitoryRoom::query()->create([
            'dormitory_building_id' => $putraBuilding->id,
            'code' => 'KM-UNIT-02',
            'name' => 'Umar-02',
            'capacity' => 2,
        ]);

        $santriPutra1 = Student::factory()->create(['education_unit_id' => $this->unit->id, 'gender' => 'L', 'status' => 'aktif']);
        $santriPutra2 = Student::factory()->create(['education_unit_id' => $this->unit->id, 'gender' => 'L', 'status' => 'aktif']);
        $santriPutri = Student::factory()->create(['education_unit_id' => $this->unit->id, 'gender' => 'P', 'status' => 'aktif']);

        // Reject female student in Putra room
        try {
            $this->service->placeStudent($santriPutri, $room1, $this->actor);
            $this->fail('Expected gender mismatch ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dormitory_room_id', $e->errors());
        }

        // Place first male student
        $placement1 = $this->service->placeStudent($santriPutra1, $room1, $this->actor);
        $this->assertSame(DormitoryPlacement::STATUS_ACTIVE, $placement1->status);
        $this->assertSame('Asrama Putra Umar / Umar-01', $santriPutra1->fresh()->current_dormitory_label);

        // Reject second male student exceeding room1 capacity (1)
        try {
            $this->service->placeStudent($santriPutra2, $room1, $this->actor);
            $this->fail('Expected capacity overflow ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dormitory_room_id', $e->errors());
        }

        // Transfer santriPutra1 to room2, freeing room1 and marking placement1 as moved
        $placement2 = $this->service->placeStudent($santriPutra1, $room2, $this->actor);
        $this->assertSame(DormitoryPlacement::STATUS_MOVED, $placement1->fresh()->status);
        $this->assertNotNull($placement1->fresh()->ended_at);
        $this->assertSame(DormitoryPlacement::STATUS_ACTIVE, $placement2->status);
        $this->assertSame('Asrama Putra Umar / Umar-02', $santriPutra1->fresh()->current_dormitory_label);

        // Now santriPutra2 fits in room1
        $placement3 = $this->service->placeStudent($santriPutra2, $room1, $this->actor);
        $this->assertSame(DormitoryPlacement::STATUS_ACTIVE, $placement3->status);
    }
}
