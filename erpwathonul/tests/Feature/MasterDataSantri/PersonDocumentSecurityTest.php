<?php

namespace Tests\Feature\MasterDataSantri;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\PersonDocument;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonDocumentSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guardian_can_only_download_visible_documents_of_linked_student_and_download_is_audited(): void
    {
        Storage::fake('local');

        $adminAkademik = $this->createUserWithRole('admin-akademik');
        $guardianUser = $this->createUserWithRole('wali-santri');
        $bendahara = $this->createUserWithRole('bendahara');

        $unit = EducationUnit::query()->where('code', 'MTs')->firstOrFail();

        $linkedStudent = Student::factory()->create(['education_unit_id' => $unit->id]);
        $otherStudent = Student::factory()->create(['education_unit_id' => $unit->id]);

        $guardian = Guardian::factory()->create(['user_id' => $guardianUser->id]);
        $linkedStudent->guardians()->attach($guardian->id, [
            'relationship_type' => 'ayah',
            'is_primary_contact' => true,
            'is_financial_responsible' => true,
        ]);

        $pdfPayload = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF";

        $this->actingAs($adminAkademik)
            ->post(route('master-data.documents.store', ['ownerType' => 'student', 'publicId' => $linkedStudent->public_id]), [
                'category' => 'kk',
                'title' => 'Kartu Keluarga Santri',
                'document_number' => '3578010101010001',
                'document_file' => UploadedFile::fake()->createWithContent('kk.pdf', $pdfPayload),
                'is_guardian_visible' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($adminAkademik)
            ->post(route('master-data.documents.store', ['ownerType' => 'student', 'publicId' => $linkedStudent->public_id]), [
                'category' => 'lainnya',
                'title' => 'Catatan Internal BK',
                'document_file' => UploadedFile::fake()->createWithContent('internal.pdf', $pdfPayload),
                'is_guardian_visible' => '0',
            ])
            ->assertRedirect();

        $this->actingAs($adminAkademik)
            ->post(route('master-data.documents.store', ['ownerType' => 'student', 'publicId' => $otherStudent->public_id]), [
                'category' => 'kk',
                'title' => 'KK Santri Lain',
                'document_file' => UploadedFile::fake()->createWithContent('other-kk.pdf', $pdfPayload),
                'is_guardian_visible' => '1',
            ])
            ->assertRedirect();

        $visibleDoc = PersonDocument::query()->where('title', 'Kartu Keluarga Santri')->firstOrFail();
        $hiddenDoc = PersonDocument::query()->where('title', 'Catatan Internal BK')->firstOrFail();
        $otherDoc = PersonDocument::query()->where('title', 'KK Santri Lain')->firstOrFail();

        Storage::disk('local')->assertExists($visibleDoc->file_path);

        $this->actingAs($guardianUser)
            ->get(route('master-data.documents.download', $visibleDoc))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; sandbox");

        $this->assertDatabaseHas(AuditLog::class, [
            'event' => 'person_document.downloaded',
            'actor_id' => $guardianUser->id,
            'auditable_id' => (string) $visibleDoc->id,
        ]);

        $this->actingAs($guardianUser)
            ->get(route('master-data.documents.download', $hiddenDoc))
            ->assertForbidden();

        $this->actingAs($guardianUser)
            ->get(route('master-data.documents.download', $otherDoc))
            ->assertForbidden();

        $this->actingAs($bendahara)
            ->get(route('master-data.documents.download', $visibleDoc))
            ->assertForbidden();

        $deletedPath = $hiddenDoc->file_path;
        $this->actingAs($adminAkademik)
            ->delete(route('master-data.documents.destroy', $hiddenDoc))
            ->assertRedirect();

        $this->assertDatabaseMissing('person_documents', ['id' => $hiddenDoc->id]);
        Storage::disk('local')->assertMissing($deletedPath);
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
