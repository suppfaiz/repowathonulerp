<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbWave;
use App\Modules\PpdbOnline\Services\PpdbConversionService;
use App\Modules\PpdbOnline\Services\PpdbPublicRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PpdbConversionDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private EducationUnit $unit;

    private PpdbConversionService $conversionService;

    private PpdbPublicRegistrationService $registrationService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->actor = User::factory()->create(['is_active' => true]);
        $this->unit = EducationUnit::factory()->create(['code' => 'MTs']);
        $year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        PpdbWave::create([
            'academic_year_id' => $year->id,
            'code' => 'W-UNIT',
            'name' => 'Gelombang Unit Test',
            'start_date' => now()->subDays(1)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'is_active' => true,
        ]);

        $this->conversionService = app(PpdbConversionService::class);
        $this->registrationService = app(PpdbPublicRegistrationService::class);
    }

    public function test_converts_siblings_into_distinct_students_sharing_one_deduplicated_guardian_and_copies_documents(): void
    {
        $first = $this->registrationService->submitApplication([
            'education_unit_id' => $this->unit->id,
            'full_name' => 'Hassan Sibling 1',
            'nik' => '3201111111110001',
            'gender' => 'L',
            'birth_place' => 'Bandung',
            'birth_date' => '2014-01-01',
            'address_line' => 'Jl. Mawar No. 5',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'guardian_name' => 'H. Mansur',
            'guardian_relationship' => 'ayah',
            'guardian_phone' => '081299988877',
        ], [
            'kk' => UploadedFile::fake()->createWithContent('kk1.pdf', '%PDF-1.4 kk1'),
            'akta_kelahiran' => UploadedFile::fake()->createWithContent('akta1.pdf', '%PDF-1.4 akta1'),
            'pas_foto' => UploadedFile::fake()->image('foto1.jpg', 200, 250),
        ])['applicant'];

        $second = $this->registrationService->submitApplication([
            'education_unit_id' => $this->unit->id,
            'full_name' => 'Husain Sibling 2',
            'nik' => '3201111111110002',
            'gender' => 'L',
            'birth_place' => 'Bandung',
            'birth_date' => '2015-02-02',
            'address_line' => 'Jl. Mawar No. 5',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'guardian_name' => 'H. Mansur',
            'guardian_relationship' => 'ayah',
            'guardian_phone' => '081299988877',
        ], [
            'kk' => UploadedFile::fake()->createWithContent('kk2.pdf', '%PDF-1.4 kk2'),
            'akta_kelahiran' => UploadedFile::fake()->createWithContent('akta2.pdf', '%PDF-1.4 akta2'),
        ])['applicant'];

        $first->update(['status' => PpdbApplicant::STATUS_ACCEPTED]);
        $second->update(['status' => PpdbApplicant::STATUS_ACCEPTED]);

        $student1 = $this->conversionService->convertSingle($first, $this->actor);
        $student2 = $this->conversionService->convertSingle($second, $this->actor);

        $this->assertNotSame($student1->nis, $student2->nis);
        $this->assertNotEmpty($student1->photo_path);
        Storage::disk('local')->assertExists($student1->photo_path);
        $this->assertSame(1, Guardian::query()->count());
        $this->assertSame(2, Student::query()->count());
        $this->assertSame(4, PersonDocument::query()->count());
    }

    public function test_reconversion_is_rejected_without_duplicating_student(): void
    {
        $applicant = $this->registrationService->submitApplication([
            'education_unit_id' => $this->unit->id,
            'full_name' => 'Zayd Tunggal',
            'gender' => 'L',
            'birth_place' => 'Bekasi',
            'birth_date' => '2014-04-04',
            'address_line' => 'Jl. Melati No. 2',
            'city' => 'Bekasi',
            'province' => 'Jawa Barat',
            'guardian_name' => 'Ibu Zayd',
            'guardian_relationship' => 'ibu',
            'guardian_phone' => '08150000123',
        ], [
            'kk' => UploadedFile::fake()->createWithContent('kk.pdf', '%PDF-1.4 kk'),
            'akta_kelahiran' => UploadedFile::fake()->createWithContent('akta.pdf', '%PDF-1.4 akta'),
        ])['applicant'];

        $applicant->update(['status' => PpdbApplicant::STATUS_ACCEPTED]);
        $this->conversionService->convertSingle($applicant, $this->actor);

        $this->expectException(ValidationException::class);
        $this->conversionService->convertSingle($applicant->fresh(), $this->actor);
    }
}
