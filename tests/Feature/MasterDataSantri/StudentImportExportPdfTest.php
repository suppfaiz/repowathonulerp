<?php

namespace Tests\Feature\MasterDataSantri;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\MasterDataSantri\Services\StudentImportService;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentImportExportPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_akademik_can_download_templates_import_students_export_safely_and_print_biodata_pdf(): void
    {
        Storage::fake('local');

        $adminAkademik = $this->createUserWithRole('admin-akademik');
        $unit = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $this->actingAs($adminAkademik)
            ->get(route('master-data.students.import.template', ['format' => 'xlsx']))
            ->assertOk();

        $this->actingAs($adminAkademik)
            ->get(route('master-data.students.import.template', ['format' => 'csv']))
            ->assertOk();

        $csv = implode("\n", [
            implode(',', StudentImportService::TEMPLATE_HEADERS),
            '2026501,,=CMD("calc"),P,Bima,2013-02-14,,MTs,2026,aktif,VII-A,Putri 1,Jl. Dahlia,Kota Bima,SDN 2,Ibu Aminah,ibu,085211122233',
        ]);

        $this->actingAs($adminAkademik)
            ->post(route('master-data.students.import.store'), [
                'spreadsheet' => UploadedFile::fake()->createWithContent('import.csv', $csv),
            ])
            ->assertRedirect(route('master-data.students.import.form'))
            ->assertSessionHas('status');

        $student = Student::query()->where('nis', '2026501')->firstOrFail();

        $this->assertDatabaseHas(AuditLog::class, [
            'event' => 'students.imported',
            'actor_id' => $adminAkademik->id,
        ]);

        $csvExport = $this->actingAs($adminAkademik)
            ->get(route('master-data.students.export', ['format' => 'csv']))
            ->assertOk();

        $exportedBody = file_get_contents($csvExport->getFile()->getPathname());
        $this->assertIsString($exportedBody);
        $this->assertStringContainsString("'=CMD(\"\"calc\"\")", $exportedBody);
        $csvExport->deleteFileAfterSend(true);
        @unlink($csvExport->getFile()->getPathname());

        $xlsxExport = $this->actingAs($adminAkademik)
            ->get(route('master-data.students.export', ['format' => 'xlsx']))
            ->assertOk();
        @unlink($xlsxExport->getFile()->getPathname());

        $this->actingAs($adminAkademik)
            ->get(route('master-data.students.export', ['format' => 'pdf']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas(AuditLog::class, [
            'event' => 'students.exported',
            'actor_id' => $adminAkademik->id,
        ]);

        $pdfResponse = $this->actingAs($adminAkademik)
            ->get(route('master-data.students.biodata-pdf', $student))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        $this->assertDatabaseHas(AuditLog::class, [
            'event' => 'students.biodata_pdf_exported',
            'auditable_id' => (string) $student->id,
        ]);

        $guardian = Guardian::factory()->create(['full_name' => 'Wali Test']);
        $student->guardians()->attach($guardian->id, ['relationship_type' => 'wali']);
        $waliUser = $this->createUserWithRole('wali-santri');
        $guardian->update(['user_id' => $waliUser->id]);

        $this->actingAs($waliUser)
            ->get(route('master-data.students.biodata-pdf', $student))
            ->assertForbidden();

        // Ensure route ordering works cleanly for Staff export & authorization.
        StaffMember::factory()->create(['full_name' => '=malicious_formula']);
        $adminPondok = $this->createUserWithRole('administrator-pondok');

        $staffCsv = $this->actingAs($adminPondok)
            ->get(route('master-data.staff.export', ['format' => 'csv']))
            ->assertOk();
        $staffCsvBody = file_get_contents($staffCsv->getFile()->getPathname());
        $this->assertStringContainsString("'=malicious_formula", (string) $staffCsvBody);
        @unlink($staffCsv->getFile()->getPathname());

        $this->actingAs($adminPondok)
            ->get(route('master-data.staff.export', ['format' => 'pdf']))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas(AuditLog::class, [
            'event' => 'staff.exported',
            'actor_id' => $adminPondok->id,
        ]);

        $this->actingAs($adminAkademik)
            ->get(route('master-data.staff.export', ['format' => 'csv']))
            ->assertForbidden();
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
