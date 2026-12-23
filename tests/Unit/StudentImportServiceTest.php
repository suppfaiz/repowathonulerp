<?php

namespace Tests\Unit;

use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Services\StudentImportService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class StudentImportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unreadable_xlsx_does_not_create_any_students(): void
    {
        $file = UploadedFile::fake()->createWithContent('broken.xlsx', 'invalid spreadsheet');
        $result = app(StudentImportService::class)->import($file, User::factory()->create());

        $this->assertFalse($result['ok']);
        $this->assertNotEmpty($result['errors']);
        $this->assertDatabaseCount('students', 0);
    }

    public function test_import_rejects_entire_batch_atomically_when_any_row_has_errors(): void
    {
        $actor = User::factory()->create();
        $unit = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        Student::factory()->create([
            'education_unit_id' => $unit->id,
            'nis' => '2026999',
        ]);

        $csv = implode("\n", [
            implode(',', StudentImportService::TEMPLATE_HEADERS),
            '2026001,,Santri Valid Satu,L,Mataram,2012-03-10,,MTs,2026,aktif,VII-A,Asrama A,Jl. Pondok 1,Lombok,SD 1,Pak Hasan,ayah,081111111111',
            '2026999,,Santri Duplikat DB,L,Mataram,2012-03-11,,UNKNOWN_UNIT,2026,aktif,VII-A,Asrama A,Jl. Pondok 2,Lombok,SD 2,Ibu Sari,ibu,',
        ]);

        $file = UploadedFile::fake()->createWithContent('bad-import.csv', $csv);
        $service = app(StudentImportService::class);
        $result = $service->import($file, $actor);

        $this->assertFalse($result['ok']);
        $this->assertSame(0, $result['created_students']);
        $this->assertNotEmpty($result['errors']);

        $this->assertDatabaseMissing('students', ['nis' => '2026001']);
        $this->assertDatabaseMissing('guardians', ['phone' => '081111111111']);
    }

    public function test_import_persists_valid_xlsx_students_and_links_guardians_with_case_insensitive_unit_code(): void
    {
        $actor = User::factory()->create();
        $tmpPath = tempnam(sys_get_temp_dir(), 'test_import_').'.xlsx';

        $writer = new Writer();
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues(StudentImportService::TEMPLATE_HEADERS));
        $writer->addRow(Row::fromValues([
            '2026101',
            '0011223344',
            'Muhammad Al-Fatih',
            'L',
            'Surabaya',
            '2011-08-17',
            '3578011708110001',
            'mts',
            '2026',
            'aktif',
            'VII-B',
            'Asrama B',
            'Jl. Masjid 5',
            'Surabaya',
            'MI Darussalam',
            'Bapak Ridwan',
            'ayah',
            '081299988877',
        ]));
        $writer->close();

        $file = new UploadedFile(
            $tmpPath,
            'santri-baru.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $service = app(StudentImportService::class);
        $result = $service->import($file, $actor);
        @unlink($tmpPath);

        $this->assertTrue($result['ok']);
        $this->assertSame(1, $result['created_students']);
        $this->assertSame(1, $result['linked_guardians']);

        $student = Student::query()->where('nis', '2026101')->firstOrFail();
        $guardian = Guardian::query()->where('phone', '081299988877')->firstOrFail();

        $this->assertSame('MTs', $student->educationUnit->code);
        $this->assertTrue($student->guardians->contains($guardian));
    }
}
