<?php

namespace Tests\Feature\MasterDataSantri;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Services\PrivateStorageService;
use Database\Seeders\EducationUnitSeeder;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GuardianIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolePermissionSeeder::class,
            MasterDataPermissionSeeder::class,
            PondokSettingSeeder::class,
            EducationUnitSeeder::class,
        ]);
    }

    public function test_guardian_form_links_login_and_student_and_preserves_siblings_on_edit(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $parent = $this->createUserWithRole('wali-santri');
        $first = Student::factory()->create();
        $second = Student::factory()->create();
        $profile = ['user_id' => $parent->id, 'full_name' => 'Wali Uji', 'phone' => '08123456789', 'is_active' => 1];
        $this->actingAs($admin)->get(route('master-data.guardians.create'))->assertOk()
            ->assertSee('Akun login orang tua')->assertSee('Santri yang diasuh');
        $this->post(route('master-data.guardians.store'), $profile + ['student_id' => $first->id])
            ->assertSessionHasErrors('relationship_type');
        $this->assertDatabaseMissing('guardians', ['user_id' => $parent->id]);
        $this->post(route('master-data.guardians.store'), $profile + ['student_id' => $first->id, 'relationship_type' => 'ibu'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $guardian = Guardian::where('user_id', $parent->id)->firstOrFail();
        $this->get(route('master-data.guardians.edit', $guardian))->assertOk()->assertSee($first->full_name);
        $this->put(route('master-data.guardians.update', $guardian), $profile + ['student_id' => $second->id, 'relationship_type' => 'ibu'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, $guardian->students()->count());
        $this->actingAs($parent)->get('/portal/santri')->assertSee($first->full_name)->assertSee($second->full_name);
    }

    public function test_guardian_detail_can_link_a_child_and_refresh_portal_access(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $parent = $this->createUserWithRole('wali-santri');
        $guardian = Guardian::factory()->create(['user_id' => $parent->id]);
        $child = Student::factory()->create();
        $page = route('master-data.guardians.show', $guardian);
        $endpoint = route('master-data.guardians.students.attach', $guardian);
        $form = ['student_id' => $child->id, 'relationship_type' => 'wali'];

        $this->actingAs($parent)->get('/portal/santri')->assertSee('Belum ada santri tertaut');
        $this->post($endpoint, $form)->assertForbidden();
        $this->actingAs($admin)->get($page)->assertOk()->assertSee('Tautkan Santri');
        $this->post($endpoint, $form)->assertRedirect($page);
        $this->assertDatabaseHas('student_guardians', ['guardian_id' => $guardian->id] + $form);
        $this->get($page)->assertSee('1 santri terhubung');
        $this->actingAs($parent)->get('/portal/santri')->assertSee($child->full_name);
    }

    public function test_one_guardian_links_multiple_children_and_wali_santri_only_sees_linked_children(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $waliUser = $this->createUserWithRole('wali-santri');

        $childA = Student::factory()->create(['full_name' => 'Zaid Anak Pertama', 'nis' => '20261001']);
        $childB = Student::factory()->create(['full_name' => 'Fatimah Anak Kedua', 'nis' => '20261002']);
        $otherChild = Student::factory()->create(['full_name' => 'Santri Orang Lain', 'nis' => '20269009']);

        // Store private photo for unrelated child to ensure guardian cannot access it via IDOR.
        $photo = UploadedFile::fake()->image('other.png', 100, 100);
        $photoPath = app(PrivateStorageService::class)->storePrivatePhoto($photo, 'students/photos', 'test');
        $otherChild->update(['photo_path' => $photoPath]);

        // Admin creates guardian linked to Wali Santri account.
        $this->actingAs($admin)
            ->post('/master-data/guardians', [
                'full_name' => 'H. Abdullah',
                'phone' => '081234567890',
                'occupation' => 'Wiraswasta',
                'user_id' => $waliUser->id,
                'is_active' => true,
            ])
            ->assertRedirect();

        $guardian = Guardian::query()->where('phone', '081234567890')->firstOrFail();

        // Attach Child A as Ayah + primary contact, and Child B as Wali.
        $this->actingAs($admin)
            ->post("/master-data/students/{$childA->public_id}/guardians", [
                'guardian_id' => $guardian->id,
                'relationship_type' => 'ayah',
                'is_primary_contact' => true,
                'is_financial_responsible' => true,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post("/master-data/students/{$childB->public_id}/guardians", [
                'guardian_id' => $guardian->id,
                'relationship_type' => 'wali',
                'is_primary_contact' => false,
                'is_financial_responsible' => true,
            ])
            ->assertRedirect();

        // The family portal replaces the administrative directory and detail pages.
        $this->actingAs($waliUser)
            ->get('/portal/santri')
            ->assertOk()
            ->assertSee('Zaid Anak Pertama')
            ->assertSee('Fatimah Anak Kedua')
            ->assertDontSee('Santri Orang Lain');

        $this->actingAs($waliUser)->get('/master-data/students')->assertForbidden();
        $this->actingAs($waliUser)->get("/master-data/students/{$childA->public_id}")->assertForbidden();
        $this->actingAs($waliUser)->get("/master-data/students/{$childB->public_id}")->assertForbidden();

        // Strict anti-IDOR: direct access to unrelated student detail, edit, or photo must return 403.
        $this->actingAs($waliUser)->get("/master-data/students/{$otherChild->public_id}")->assertForbidden();
        $this->actingAs($waliUser)->get("/master-data/students/{$otherChild->public_id}/photo")->assertForbidden();
        $this->actingAs($waliUser)->get("/master-data/students/{$childA->public_id}/edit")->assertForbidden();

        $guardian->update(['is_active' => false]);
        $this->get('/portal/santri')->assertOk()->assertDontSee('Zaid Anak Pertama')->assertDontSee('Fatimah Anak Kedua');

        app(PrivateStorageService::class)->deleteIfExists($photoPath);
    }

    public function test_guardian_with_active_linked_students_cannot_be_archived_until_detached(): void
    {
        $admin = $this->createUserWithRole('admin-akademik');
        $guardian = Guardian::factory()->create();
        $student = Student::factory()->create();
        $guardian->students()->attach($student->id, [
            'relationship_type' => 'ayah',
            'is_primary_contact' => true,
        ]);

        // Attempt to archive guardian while still linked to an active student must fail cleanly.
        $this->actingAs($admin)
            ->from("/master-data/guardians/{$guardian->public_id}")
            ->delete("/master-data/guardians/{$guardian->public_id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('guardians', [
            'id' => $guardian->id,
            'deleted_at' => null,
        ]);

        // Detach link first, then archive succeeds.
        $this->actingAs($admin)
            ->delete("/master-data/students/{$student->public_id}/guardians/{$guardian->public_id}")
            ->assertRedirect();

        $this->actingAs($admin)
            ->delete("/master-data/guardians/{$guardian->public_id}")
            ->assertRedirect('/master-data/guardians');

        $this->assertSoftDeleted('guardians', ['id' => $guardian->id]);
    }

    private function createUserWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create();
        $user->roles()->attach($role->id);

        return $user;
    }
}
