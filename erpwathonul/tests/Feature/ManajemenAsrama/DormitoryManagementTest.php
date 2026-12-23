<?php

namespace Tests\Feature\ManajemenAsrama;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryPlacement;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DormitoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $pengurusAsrama;

    private EducationUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->pengurusAsrama = $this->makeUserWithRole('pengurus-asrama');
        $this->unit = EducationUnit::query()->firstOrFail();
    }

    private function makeUserWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    public function test_pengurus_asrama_can_create_buildings_rooms_and_enforce_gender_and_capacity(): void
    {
        $this->actingAs($this->pengurusAsrama)
            ->post(route('dormitories.buildings.store'), [
                'code' => 'GD-PA-1',
                'name' => 'Gedung Abu Bakar',
                'gender_policy' => 'putra',
                'is_active' => true,
            ])
            ->assertRedirect(route('dormitories.index'));

        $building = DormitoryBuilding::query()->where('code', 'GD-PA-1')->firstOrFail();

        $this->actingAs($this->pengurusAsrama)
            ->post(route('dormitories.rooms.store'), [
                'dormitory_building_id' => $building->id,
                'code' => 'KM-TEST-AB-01',
                'name' => 'Abu Bakar Test 01',
                'capacity' => 1,
                'is_active' => true,
            ])
            ->assertRedirect(route('dormitories.index'));

        $room = DormitoryRoom::query()->where('code', 'KM-TEST-AB-01')->firstOrFail();

        $male = Student::factory()->create(['education_unit_id' => $this->unit->id, 'gender' => 'L', 'status' => 'aktif']);
        $female = Student::factory()->create(['education_unit_id' => $this->unit->id, 'gender' => 'P', 'status' => 'aktif']);

        $this->actingAs($this->pengurusAsrama)
            ->post(route('dormitories.placements.store'), [
                'student_id' => $female->id,
                'dormitory_room_id' => $room->id,
            ])
            ->assertSessionHasErrors('dormitory_room_id');

        $this->actingAs($this->pengurusAsrama)
            ->post(route('dormitories.placements.store'), [
                'student_id' => $male->id,
                'dormitory_room_id' => $room->id,
            ])
            ->assertRedirect(route('dormitories.index'));

        $this->assertSame('Gedung Abu Bakar / Abu Bakar Test 01', $male->fresh()->current_dormitory_label);
        $this->assertSame(1, DormitoryPlacement::query()->where('student_id', $male->id)->where('status', 'active')->count());
        $this->assertTrue(AuditLog::query()->where('event', 'dormitory.student_placed')->exists());

        // Student leaving pondok closes active dormitory placement and frees bed capacity
        app(\App\Modules\MasterDataSantri\Services\StudentService::class)->update($male, [
            'nis' => $male->nis,
            'full_name' => $male->full_name,
            'gender' => $male->gender,
            'status' => 'keluar',
        ], $this->pengurusAsrama);

        $this->assertNull($male->fresh()->current_dormitory_label);
        $this->assertSame(0, $room->activePlacements()->count());
        $this->assertSame(DormitoryPlacement::STATUS_COMPLETED, DormitoryPlacement::query()->where('student_id', $male->id)->firstOrFail()->status);
    }

    public function test_unauthorized_roles_cannot_manage_dormitories(): void
    {
        $bendahara = $this->makeUserWithRole('bendahara');

        $this->actingAs($bendahara)->get(route('dormitories.index'))->assertForbidden();
        $this->actingAs($bendahara)->post(route('dormitories.buildings.store'), [
            'code' => 'GD-UNAUTH',
            'name' => 'Ilegal',
            'gender_policy' => 'putra',
        ])->assertForbidden();
    }
}
