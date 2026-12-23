<?php

namespace Tests\Feature\PpdbOnline;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbApplicantDocument;
use App\Modules\PpdbOnline\Models\PpdbWave;
use App\Modules\PpdbOnline\Services\PpdbPublicRegistrationService;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\WebsiteAndPpdbPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbCommitteeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $akademikUser;

    private User $guruUser;

    private User $guardianUser;

    private AcademicYear $year;

    private PpdbApplicant $applicant;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(RolePermissionSeeder::class);
        $this->seed(WebsiteAndPpdbPermissionSeeder::class);

        $akademikRole = Role::query()->where('slug', 'admin-akademik')->firstOrFail();
        $this->akademikUser = User::factory()->create(['is_active' => true]);
        $this->akademikUser->roles()->attach($akademikRole->id);

        $guruRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();
        $this->guruUser = User::factory()->create(['is_active' => true]);
        $this->guruUser->roles()->attach($guruRole->id);

        $waliRole = Role::query()->where('slug', 'wali-santri')->firstOrFail();
        $this->guardianUser = User::factory()->create(['is_active' => true]);
        $this->guardianUser->roles()->attach($waliRole->id);

        $unit = EducationUnit::factory()->create(['code' => 'MTs']);
        $this->year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        PpdbWave::create([
            'academic_year_id' => $this->year->id,
            'code' => 'W-COMMITTEE',
            'name' => 'Gelombang Panitia',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'is_active' => true,
        ]);

        $created = app(PpdbPublicRegistrationService::class)->submitApplication([
            'education_unit_id' => $unit->id,
            'full_name' => 'Bilal Calon Santri',
            'gender' => 'L',
            'birth_place' => 'Tasikmalaya',
            'birth_date' => '2014-08-08',
            'address_line' => 'Jl. Cempaka No. 1',
            'city' => 'Tasikmalaya',
            'province' => 'Jawa Barat',
            'guardian_name' => 'Bapak Bilal',
            'guardian_relationship' => 'ayah',
            'guardian_phone' => '08130000011',
        ], [
            'kk' => UploadedFile::fake()->createWithContent('kk.pdf', '%PDF-1.4 valid-kk'),
            'akta_kelahiran' => UploadedFile::fake()->createWithContent('akta.pdf', '%PDF-1.4 valid-akta'),
        ]);

        $this->applicant = $created['applicant'];
    }

    public function test_non_ppdb_roles_cannot_access_waves_applicants_or_private_documents(): void
    {
        $doc = PpdbApplicantDocument::query()->firstOrFail();

        foreach ([$this->guruUser, $this->guardianUser] as $unauthorized) {
            $this->actingAs($unauthorized)->get(route('ppdb.admin.waves.index'))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('ppdb.admin.applicants.index'))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('ppdb.admin.applicants.show', $this->applicant))->assertForbidden();
            $this->actingAs($unauthorized)->get(route('ppdb.admin.documents.download', $doc))->assertForbidden();
        }
    }

    public function test_wave_management_private_document_download_concurrency_and_selection_decisions(): void
    {
        // Invalid end_date < start_date rejected
        $this->actingAs($this->akademikUser)
            ->from(route('ppdb.admin.waves.index'))
            ->post(route('ppdb.admin.waves.store'), [
                'academic_year_id' => $this->year->id,
                'code' => 'W-BAD-DATE',
                'name' => 'Gelombang Salah Tanggal',
                'start_date' => '2026-08-10',
                'end_date' => '2026-08-01',
            ])
            ->assertSessionHasErrors('end_date');

        // Authorized committee downloads private applicant document with sandboxed headers
        $doc = PpdbApplicantDocument::query()->firstOrFail();
        $this->actingAs($this->akademikUser)
            ->get(route('ppdb.admin.documents.download', $doc))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // Optimistic concurrency rejection on stale timestamp
        $staleTs = $this->applicant->updated_at->subMinute()->toIso8601String();
        $this->actingAs($this->akademikUser)
            ->from(route('ppdb.admin.applicants.show', $this->applicant))
            ->post(route('ppdb.admin.applicants.status', $this->applicant), [
                'status' => PpdbApplicant::STATUS_ACCEPTED,
                'expected_updated_at' => $staleTs,
            ])
            ->assertSessionHasErrors('expected_updated_at');

        // Valid verification -> accepted decision writes audit log
        $this->actingAs($this->akademikUser)
            ->post(route('ppdb.admin.applicants.status', $this->applicant), [
                'status' => PpdbApplicant::STATUS_ACCEPTED,
                'review_notes' => 'Berkas lengkap dan lulus wawancara masuk pondok.',
                'document_decisions' => [
                    $doc->public_id => 'approved',
                ],
                'expected_updated_at' => $this->applicant->updated_at->toIso8601String(),
            ])
            ->assertRedirect(route('ppdb.admin.applicants.show', $this->applicant));

        $this->assertSame(PpdbApplicant::STATUS_ACCEPTED, $this->applicant->fresh()->status);
        $this->assertSame('approved', $doc->fresh()->verification_status);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'ppdb.applicant_status_updated',
            'module' => 'ppdb',
            'auditable_id' => (string) $this->applicant->id,
        ]);
    }
}
