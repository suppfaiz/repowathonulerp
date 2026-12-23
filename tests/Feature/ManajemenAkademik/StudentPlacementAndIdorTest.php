<?php

namespace Tests\Feature\ManajemenAkademik;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Services\StudentPlacementService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use Database\Seeders\AcademicBaselineSeeder;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\EducationUnitSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPlacementAndIdorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            MasterDataPermissionSeeder::class,
            AcademicPermissionSeeder::class,
            PondokSettingSeeder::class,
            EducationUnitSeeder::class,
            AcademicBaselineSeeder::class,
        ]);
    }

    public function test_admin_akademik_can_place_and_transfer_student_with_synced_profile_history(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $year = AcademicYear::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $roomA = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 7A',
            'gender_policy' => 'campur',
            'capacity' => 25,
        ]);
        $roomB = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'name' => 'MTs 7B',
            'gender_policy' => 'campur',
            'capacity' => 25,
        ]);
        $student = Student::factory()->create([
            'education_unit_id' => $mts->id,
            'full_name' => 'Zaid Al-Harits',
            'status' => 'aktif',
        ]);

        $this->actingAs($admin)
            ->post('/academic/enrollments', [
                'classroom_id' => $roomA->id,
                'student_id' => $student->id,
                'started_at' => '2026-07-15',
            ])
            ->assertRedirect();

        $enrollment = StudentEnrollment::query()->firstOrFail();
        $this->assertSame('MTs 7A', $student->fresh()->current_class_label);

        $this->actingAs($admin)
            ->post("/academic/enrollments/{$enrollment->public_id}/transfer", [
                'target_classroom_id' => $roomB->id,
                'effective_date' => '2026-08-01',
                'notes' => 'Mutasi internal',
            ])
            ->assertRedirect();

        $this->assertSame('MTs 7B', $student->fresh()->current_class_label);

        $this->actingAs($admin)
            ->get("/master-data/students/{$student->public_id}")
            ->assertOk()
            ->assertSee('Riwayat Kelas Akademik')
            ->assertSee('MTs 7B')
            ->assertSee('MTs 7A');
    }

    public function test_santri_and_wali_santri_are_isolated_on_my_academic_and_blocked_from_admin_routes(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $santriUser = $this->createUserWithRole('santri');
        $waliUser = $this->createUserWithRole('wali-santri');

        $year = AcademicYear::query()->active()->firstOrFail();
        $mts = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $roomOwn = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'name' => 'Kelas Sendiri 8A',
            'gender_policy' => 'campur',
        ]);
        $roomOther = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $mts->id,
            'name' => 'Kelas Orang Lain 8B',
            'gender_policy' => 'campur',
        ]);

        $ownStudent = Student::factory()->create([
            'user_id' => $santriUser->id,
            'education_unit_id' => $mts->id,
            'full_name' => 'Santri Sendiri',
            'status' => 'aktif',
        ]);
        $otherStudent = Student::factory()->create([
            'education_unit_id' => $mts->id,
            'full_name' => 'Santri Lain',
            'status' => 'aktif',
        ]);

        $guardian = Guardian::factory()->create(['user_id' => $waliUser->id]);
        $ownStudent->guardians()->attach($guardian->id, [
            'relationship_type' => 'ayah',
            'is_primary_contact' => true,
            'is_financial_responsible' => true,
            'lives_with_guardian' => true,
        ]);

        $placement = app(StudentPlacementService::class);
        $ownEnrollment = $placement->place($roomOwn, $ownStudent, [], $admin);
        $placement->place($roomOther, $otherStudent, [], $admin);

        // Santri sees only own placement
        $this->actingAs($santriUser)
            ->get('/academic/my')
            ->assertOk()
            ->assertSee('Santri Sendiri')
            ->assertSee('Kelas Sendiri 8A')
            ->assertDontSee('Santri Lain')
            ->assertDontSee('Kelas Orang Lain 8B');

        // Wali santri sees only linked child placement
        $this->actingAs($waliUser)
            ->get('/academic/my')
            ->assertOk()
            ->assertSee('Santri Sendiri')
            ->assertSee('Kelas Sendiri 8A')
            ->assertDontSee('Santri Lain')
            ->assertDontSee('Kelas Orang Lain 8B');

        // Both forbidden from classroom directory, placement, and transfer routes
        foreach ([$santriUser, $waliUser] as $portalUser) {
            $this->actingAs($portalUser)->get('/academic/classrooms')->assertForbidden();
            $this->actingAs($portalUser)->get("/academic/classrooms/{$roomOwn->public_id}")->assertForbidden();
            $this->actingAs($portalUser)->post('/academic/enrollments', [
                'classroom_id' => $roomOwn->id,
                'student_id' => $otherStudent->id,
            ])->assertForbidden();
            $this->actingAs($portalUser)->post("/academic/enrollments/{$ownEnrollment->public_id}/transfer", [
                'target_classroom_id' => $roomOther->id,
            ])->assertForbidden();
        }
    }

    private function createUserWithRole(string $roleSlug): User
    {
        $user = User::factory()->create([
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user;
    }
}
