<?php

namespace Tests\Feature\MasterDataPegawai;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataPegawai\Livewire\StaffDirectory;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_pondok_can_create_update_archive_and_view_dual_role_staff(): void
    {
        Storage::fake('local');

        $adminPondok = $this->createUserWithRole('administrator-pondok');
        $linkedUser = $this->createUserWithRole('guru-ustaz');
        $unit = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $this->actingAs($adminPondok)
            ->post(route('master-data.staff.store'), [
                'employee_number' => 'PEG-2026-001',
                'full_name' => 'Ustadz Ahmad Fauzi, M.Pd.',
                'gender' => 'L',
                'birth_place' => 'Nganjuk',
                'birth_date' => '1990-05-12',
                'phone' => '081234567890',
                'email' => 'fauzi@wathonul.test',
                'personnel_category' => 'guru_dan_pegawai',
                'employment_status' => 'tetap',
                'join_date' => '2020-07-01',
                'user_id' => $linkedUser->id,
                'primary_education_unit_id' => $unit->id,
                'nuptk' => '1234567890123456',
                'teaching_specialty' => 'Fiqih & Bahasa Arab',
                'certification_status' => 'Bersertifikat Pendidik',
                'is_tahfidz_mentor' => '1',
                'department' => 'Kesantrian & Kurikulum',
                'position_title' => 'Kepala Bagian Tahfidz',
                'work_shift' => 'Penuh Waktu',
                'photo' => UploadedFile::fake()->image('ustadz.jpg', 300, 300),
            ])
            ->assertRedirect();

        $staff = StaffMember::query()->where('employee_number', 'PEG-2026-001')->firstOrFail();
        $originalPublicId = $staff->public_id;

        $this->assertNotNull($staff->teacher);
        $this->assertNotNull($staff->employee);
        $this->assertTrue($staff->teacher->is_tahfidz_mentor);
        $this->assertSame('Kepala Bagian Tahfidz', $staff->employee->position_title);
        $this->assertNotNull($staff->photo_path);
        Storage::disk('local')->assertExists($staff->photo_path);

        $this->actingAs($adminPondok)
            ->get(route('master-data.staff.photo', $staff))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $staleTimestamp = $staff->updated_at?->toIso8601String();
        $this->travel(2)->seconds();

        $this->actingAs($adminPondok)
            ->put(route('master-data.staff.update', $staff), [
                'expected_updated_at' => $staleTimestamp,
                'employee_number' => 'PEG-2026-001',
                'full_name' => 'Ustadz Ahmad Fauzi, M.Pd.',
                'gender' => 'L',
                'personnel_category' => 'guru_ustaz',
                'employment_status' => 'tetap',
                'primary_education_unit_id' => $unit->id,
                'nuptk' => '1234567890123456',
                'teaching_specialty' => 'Kitab Kuning',
            ])
            ->assertRedirect(route('master-data.staff.show', $staff));

        $staff->refresh();
        $this->assertSame($originalPublicId, $staff->public_id);
        $this->assertNotNull($staff->teacher);
        $this->assertNull($staff->employee);

        $this->actingAs($adminPondok)
            ->put(route('master-data.staff.update', $staff), [
                'expected_updated_at' => $staleTimestamp,
                'employee_number' => 'PEG-2026-001',
                'full_name' => 'Ustadz Ahmad Fauzi (Basi)',
                'gender' => 'L',
                'personnel_category' => 'guru_ustaz',
                'employment_status' => 'tetap',
            ])
            ->assertSessionHasErrors('expected_updated_at');

        $this->actingAs($adminPondok)
            ->delete(route('master-data.staff.archive', $staff))
            ->assertRedirect(route('master-data.staff.index'));

        $this->assertSoftDeleted('staff_members', ['id' => $staff->id]);
    }

    public function test_role_boundaries_and_directory_filtering_for_staff_module(): void
    {
        $unit = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $teacherStaff = StaffMember::factory()->create([
            'full_name' => 'Ustadz Ridwan Kamilul',
            'personnel_category' => 'guru_ustaz',
            'employment_status' => 'tetap',
        ]);
        $teacherStaff->teacher()->create([
            'primary_education_unit_id' => $unit->id,
            'teaching_specialty' => 'Nahwu Shorof',
        ]);

        $employeeStaff = StaffMember::factory()->create([
            'full_name' => 'Bapak Slamet Raharjo',
            'personnel_category' => 'pegawai_tendik',
            'employment_status' => 'kontrak',
        ]);
        $employeeStaff->employee()->create([
            'department' => 'Tata Usaha',
            'position_title' => 'Staf Administrasi',
        ]);

        $guruUser = $this->createUserWithRole('guru-ustaz');
        $waliSantri = $this->createUserWithRole('wali-santri');

        $this->actingAs($waliSantri)
            ->get(route('master-data.staff.index'))
            ->assertForbidden();

        $this->actingAs($guruUser)
            ->get(route('master-data.staff.index'))
            ->assertOk();

        $this->actingAs($guruUser)
            ->get(route('master-data.staff.create'))
            ->assertForbidden();

        $this->actingAs($guruUser)
            ->post(route('master-data.staff.store'), [
                'full_name' => 'Percobaan Tidak Sah',
                'gender' => 'L',
                'personnel_category' => 'pegawai_tendik',
                'employment_status' => 'tetap',
            ])
            ->assertForbidden();

        $this->actingAs($guruUser);
        Livewire::test(StaffDirectory::class)
            ->set('personnelCategoryFilter', 'pegawai_tendik')
            ->assertSee('Bapak Slamet Raharjo')
            ->assertDontSee('Ustadz Ridwan Kamilul')
            ->set('personnelCategoryFilter', '')
            ->set('search', 'Ridwan')
            ->assertSee('Ustadz Ridwan Kamilul')
            ->assertDontSee('Bapak Slamet Raharjo');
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
