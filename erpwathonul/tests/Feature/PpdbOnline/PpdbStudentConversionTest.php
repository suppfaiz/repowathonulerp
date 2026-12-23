<?php

namespace Tests\Feature\PpdbOnline;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbWave;
use App\Modules\PpdbOnline\Services\PpdbPublicRegistrationService;
use Database\Seeders\MasterDataPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WebsiteAndPpdbPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbStudentConversionTest extends TestCase
{
    use RefreshDatabase;

    private User $akademikUser;

    private User $guruUser;

    private EducationUnit $unit;

    private PpdbPublicRegistrationService $registrationService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(RolePermissionSeeder::class);
        $this->seed(MasterDataPermissionSeeder::class);
        $this->seed(WebsiteAndPpdbPermissionSeeder::class);

        $akademikRole = Role::query()->where('slug', 'admin-akademik')->firstOrFail();
        $this->akademikUser = User::factory()->create(['is_active' => true]);
        $this->akademikUser->roles()->attach($akademikRole->id);

        $guruRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $this->guruUser = User::factory()->create(['is_active' => true]);
        $this->guruUser->roles()->attach($guruRole->id);

        $this->unit = EducationUnit::factory()->create(['code' => 'MA']);
        $year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        PpdbWave::create([
            'academic_year_id' => $year->id,
            'code' => 'W-CONV',
            'name' => 'Gelombang Konversi',
            'start_date' => now()->subDays(1)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'is_active' => true,
        ]);

        $this->registrationService = app(PpdbPublicRegistrationService::class);
    }

    private function createApplicant(string $name, ?string $nik, string $status): PpdbApplicant
    {
        $applicant = $this->registrationService->submitApplication([
            'education_unit_id' => $this->unit->id,
            'full_name' => $name,
            'nik' => $nik,
            'gender' => 'P',
            'birth_place' => 'Bogor',
            'birth_date' => '2012-06-06',
            'address_line' => 'Jl. Raya Pondok No. 8',
            'city' => 'Bogor',
            'province' => 'Jawa Barat',
            'guardian_name' => 'Wali '.$name,
            'guardian_relationship' => 'ayah',
            'guardian_phone' => '0818000'.random_int(1000, 9999),
        ], [
            'kk' => UploadedFile::fake()->createWithContent('kk.pdf', '%PDF-1.4 kk'),
            'akta_kelahiran' => UploadedFile::fake()->createWithContent('akta.pdf', '%PDF-1.4 akta'),
        ])['applicant'];

        $applicant->update(['status' => $status]);

        return $applicant->fresh();
    }

    public function test_unauthorized_user_cannot_convert_applicants_and_non_accepted_are_rejected(): void
    {
        $pending = $this->createApplicant('Pending Santri', null, PpdbApplicant::STATUS_PENDING);

        $this->actingAs($this->guruUser)
            ->post(route('ppdb.admin.applicants.convert', $pending))
            ->assertForbidden();

        $this->actingAs($this->akademikUser)
            ->from(route('ppdb.admin.applicants.show', $pending))
            ->post(route('ppdb.admin.applicants.convert', $pending))
            ->assertSessionHasErrors('conversion');

        $this->assertDatabaseCount('students', 0);
    }

    public function test_batch_conversion_converts_valid_accepted_skips_nik_collision_and_prevents_double_conversion(): void
    {
        // Existing active student with colliding NIK
        Student::factory()->create([
            'education_unit_id' => $this->unit->id,
            'nik' => '3209999999990001',
            'full_name' => 'Santri Eksisting NIK Sama',
        ]);

        $validAccepted = $this->createApplicant('Aisyah Diterima Sah', '3209999999990002', PpdbApplicant::STATUS_ACCEPTED);
        $nikCollision = $this->createApplicant('Fulanah NIK Bentrok', '3209999999990001', PpdbApplicant::STATUS_ACCEPTED);

        $this->actingAs($this->akademikUser)
            ->post(route('ppdb.admin.applicants.convert-batch'), [
                'applicant_public_ids' => [
                    $validAccepted->public_id,
                    $nikCollision->public_id,
                ],
            ])
            ->assertRedirect(route('ppdb.admin.applicants.index'));

        $validAccepted->refresh();
        $nikCollision->refresh();

        $this->assertNotNull($validAccepted->converted_student_id);
        $this->assertNull($nikCollision->converted_student_id);
        $this->assertDatabaseCount('students', 2); // 1 existing + 1 valid converted
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'ppdb.applicant_converted',
            'module' => 'ppdb',
            'auditable_id' => (string) $validAccepted->id,
        ]);

        // Re-converting already converted applicant via single endpoint fails cleanly
        $this->actingAs($this->akademikUser)
            ->from(route('ppdb.admin.applicants.show', $validAccepted))
            ->post(route('ppdb.admin.applicants.convert', $validAccepted))
            ->assertSessionHasErrors('conversion');

        $this->assertDatabaseCount('students', 2);
    }
}
