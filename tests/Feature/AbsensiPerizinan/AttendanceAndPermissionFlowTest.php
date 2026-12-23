<?php

namespace Tests\Feature\AbsensiPerizinan;

use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceAndPermissionFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    private User $pengurusAsrama;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->guru = $this->makeUserWithRole('guru-ustaz');
        $this->pengurusAsrama = $this->makeUserWithRole('pengurus-asrama');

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

    public function test_attendance_batch_saves_without_duplicate_rows_and_tracks_updates_in_audit_log(): void
    {
        $date = now()->toDateString();

        $this->actingAs($this->guru)
            ->post(route('attendance.store'), [
                'attendance_date' => $date,
                'session_type' => 'sekolah',
                'scope_key' => 'kelas-7a',
                'records' => [
                    ['student_id' => $this->student->id, 'status' => 'hadir', 'notes' => 'Tepat waktu'],
                ],
            ])
            ->assertRedirect();

        // Resubmit updated status on identical key
        $this->actingAs($this->guru)
            ->post(route('attendance.store'), [
                'attendance_date' => $date,
                'session_type' => 'sekolah',
                'scope_key' => 'kelas-7a',
                'records' => [
                    ['student_id' => $this->student->id, 'status' => 'sakit', 'notes' => 'Demam siang'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1, StudentAttendance::query()->count());
        $this->assertSame('sakit', StudentAttendance::query()->firstOrFail()->status);
        $this->assertTrue(AuditLog::query()->where('event', 'attendance.status_updated')->exists());
    }

    public function test_permission_workflow_approves_and_flags_late_return_with_rbac_guards(): void
    {
        $departure = now()->subHours(5);
        $expectedReturn = now()->subHour();

        $this->actingAs($this->guru)
            ->post(route('permissions.store'), [
                'student_id' => $this->student->id,
                'permission_type' => 'pulang',
                'reason' => 'Acara keluarga mendesak',
                'destination' => 'Yogyakarta',
                'pickup_person_name' => 'Ahmad Wali',
                'pickup_person_phone' => '08123456789',
                'departure_at' => $departure->format('Y-m-d H:i:s'),
                'expected_return_at' => $expectedReturn->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('permissions.index'));

        $permission = StudentPermission::query()->firstOrFail();
        $this->assertSame(StudentPermission::STATUS_PENDING, $permission->status);

        // Santri and Bendahara cannot approve
        $santri = $this->makeUserWithRole('santri');
        $bendahara = $this->makeUserWithRole('bendahara');

        $this->actingAs($santri)->post(route('permissions.approve', $permission))->assertForbidden();
        $this->actingAs($bendahara)->post(route('permissions.approve', $permission))->assertForbidden();

        // Pengurus Asrama approves
        $this->actingAs($this->pengurusAsrama)
            ->post(route('permissions.approve', $permission), ['approval_notes' => 'Diizinkan'])
            ->assertRedirect(route('permissions.index'));

        $this->assertSame(StudentPermission::STATUS_APPROVED, $permission->fresh()->status);

        // Return earlier than departure must be rejected
        $this->actingAs($this->pengurusAsrama)
            ->post(route('permissions.return', $permission), [
                'actual_returned_at' => $departure->copy()->subHour()->format('Y-m-d H:i:s'),
            ])
            ->assertSessionHasErrors('actual_returned_at');

        // Return recorded after expected_return_at -> is_late = true
        $this->actingAs($this->pengurusAsrama)
            ->post(route('permissions.return', $permission), [
                'actual_returned_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect(route('permissions.index'));

        $permission->refresh();
        $this->assertSame(StudentPermission::STATUS_RETURNED, $permission->status);
        $this->assertTrue($permission->is_late);
        $this->assertSame('Sudah Kembali (Terlambat)', $permission->statusLabel());
        $this->assertTrue(AuditLog::query()->where('event', 'permission.returned')->exists());
    }
}
