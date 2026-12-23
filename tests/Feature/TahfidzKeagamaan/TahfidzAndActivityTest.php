<?php

namespace Tests\Feature\TahfidzKeagamaan;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use App\Modules\TahfidzKeagamaan\Models\ReligiousActivity;
use App\Modules\TahfidzKeagamaan\Services\TahfidzService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahfidzAndActivityTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->guru = $this->makeUserWithRole('guru-ustaz');
        $unit = EducationUnit::query()->firstOrFail();
        $this->student = Student::factory()->create(['education_unit_id' => $unit->id, 'status' => 'aktif']);
    }

    private function makeUserWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    public function test_mentor_can_log_ziyadah_murojaah_and_religious_activity_with_validation(): void
    {
        // Reject invalid Juz (>30) or ayah_end < ayah_start
        $this->actingAs($this->guru)
            ->post(route('tahfidz.records.store'), [
                'student_id' => $this->student->id,
                'record_date' => now()->toDateString(),
                'record_type' => 'ziyadah',
                'juz_number' => 31,
                'surah_name' => 'An-Naba',
                'ayah_start' => 20,
                'ayah_end' => 10,
                'quality_grade' => 'mumtaz',
            ])
            ->assertSessionHasErrors(['juz_number', 'ayah_end']);

        $this->actingAs($this->guru)
            ->post(route('tahfidz.records.store'), [
                'student_id' => $this->student->id,
                'record_date' => now()->toDateString(),
                'record_type' => 'ziyadah',
                'juz_number' => 30,
                'surah_name' => 'An-Naba',
                'ayah_start' => 1,
                'ayah_end' => 40,
                'quality_grade' => 'mumtaz',
            ])
            ->assertRedirect(route('tahfidz.index'));

        $this->actingAs($this->guru)
            ->post(route('tahfidz.records.store'), [
                'student_id' => $this->student->id,
                'record_date' => now()->toDateString(),
                'record_type' => 'murojaah',
                'juz_number' => 29,
                'surah_name' => 'Al-Mulk',
                'ayah_start' => 1,
                'ayah_end' => 30,
                'quality_grade' => 'jayyid_jiddan',
            ])
            ->assertRedirect(route('tahfidz.index'));

        $this->actingAs($this->guru)
            ->post(route('tahfidz.activities.store'), [
                'title' => 'Kajian Kitab Akhlak',
                'activity_type' => 'kajian_kitab',
                'activity_date' => now()->toDateString(),
                'location' => 'Masjid Agung Pondok',
                'participant_count' => 120,
            ])
            ->assertRedirect(route('tahfidz.index'));

        $summary = app(TahfidzService::class)->summarizeForStudent($this->student);
        $this->assertSame(2, $summary['total_records']);
        $this->assertSame(1, $summary['ziyadah_count']);
        $this->assertSame(1, $summary['murojaah_count']);
        $this->assertSame(1, $summary['distinct_juz_ziyadah']);

        $this->assertTrue(ReligiousActivity::query()->where('title', 'Kajian Kitab Akhlak')->exists());
        $this->assertTrue(AuditLog::query()->where('event', 'tahfidz.record_logged')->exists());
        $this->assertTrue(AuditLog::query()->where('event', 'tahfidz.activity_logged')->exists());
    }

    public function test_unauthorized_roles_cannot_record_tahfidz_or_activities(): void
    {
        $santri = $this->makeUserWithRole('santri');
        $bendahara = $this->makeUserWithRole('bendahara');

        $this->actingAs($santri)->get(route('tahfidz.index'))->assertForbidden();
        $this->actingAs($bendahara)->post(route('tahfidz.records.store'), [
            'student_id' => $this->student->id,
            'record_date' => now()->toDateString(),
            'record_type' => 'ziyadah',
            'juz_number' => 30,
            'surah_name' => 'An-Naba',
            'ayah_start' => 1,
            'ayah_end' => 10,
            'quality_grade' => 'mumtaz',
        ])->assertForbidden();
    }
}
