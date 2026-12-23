<?php

namespace Tests\Feature\ReportingPortal;

use App\Modules\AbsensiPerizinan\Models\StudentAttendance;
use App\Modules\AbsensiPerizinan\Models\StudentPermission;
use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Services\FinanceService;
use App\Modules\ManajemenAsrama\Models\DormitoryBuilding;
use App\Modules\ManajemenAsrama\Models\DormitoryRoom;
use App\Modules\ManajemenAsrama\Services\DormitoryService;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\ReportingAnalytics\Services\OperationalReportService;
use App\Modules\TahfidzKeagamaan\Models\TahfidzRecord;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingExportAndPortalIdorTest extends TestCase
{
    use RefreshDatabase;

    private User $pengasuh;

    private User $bendahara;

    private User $waliUser;

    private Student $childOne;

    private Student $childTwo;

    private Student $strangerChild;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->pengasuh = $this->makeUserWithRole('pengasuh');
        $this->bendahara = $this->makeUserWithRole('bendahara');
        $this->waliUser = $this->makeUserWithRole('wali-santri');

        $unit = EducationUnit::query()->firstOrFail();

        $this->childOne = Student::factory()->create(['education_unit_id' => $unit->id, 'gender' => 'L', 'status' => 'aktif']);
        $this->childTwo = Student::factory()->create(['education_unit_id' => $unit->id, 'gender' => 'L', 'status' => 'aktif']);
        $this->strangerChild = Student::factory()->create(['education_unit_id' => $unit->id, 'gender' => 'L', 'status' => 'aktif']);

        $guardian = Guardian::factory()->create(['user_id' => $this->waliUser->id]);
        $guardian->students()->attach($this->childOne->id, ['relationship_type' => 'ayah', 'is_primary_contact' => true, 'is_financial_responsible' => true]);
        $guardian->students()->attach($this->childTwo->id, ['relationship_type' => 'ayah', 'is_primary_contact' => false, 'is_financial_responsible' => true]);
    }

    private function makeUserWithRole(string $slug): User
    {
        $user = User::factory()->create();
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    public function test_leadership_can_view_reports_and_export_formula_safe_csv_and_pdf(): void
    {
        $feeType = FeeType::query()->create([
            'code' => 'RPT-SYH',
            'name' => 'Syahriah Report',
            'billing_cycle' => 'bulanan',
            'default_amount' => 450000,
        ]);

        $financeService = app(FinanceService::class);
        $inv = $financeService->issueInvoice([
            'student_id' => $this->childOne->id,
            'fee_type_id' => $feeType->id,
            'due_date' => now()->addDays(7)->toDateString(),
        ], $this->bendahara);
        $financeService->recordPayment($inv, ['amount' => 450000, 'payment_method' => 'tunai'], $this->bendahara);

        $building = DormitoryBuilding::query()->create([
            'code' => 'GD-RPT',
            'name' => '=HYPERLINK("http://evil.test","Click")',
            'gender_policy' => 'putra',
        ]);
        $room = DormitoryRoom::query()->create([
            'dormitory_building_id' => $building->id,
            'code' => 'KM-RPT-1',
            'name' => 'RPT-01',
            'capacity' => 4,
        ]);
        app(DormitoryService::class)->placeStudent($this->childOne, $room, $this->pengasuh);

        StudentAttendance::query()->create([
            'student_id' => $this->childOne->id,
            'attendance_date' => now()->toDateString(),
            'session_type' => 'harian',
            'scope_key' => 'pondok',
            'status' => 'hadir',
        ]);

        StudentPermission::query()->create([
            'permission_number' => 'IZN-RPT-1',
            'student_id' => $this->childOne->id,
            'permission_type' => 'pulang',
            'reason' => 'Sakit keluarga',
            'destination' => 'Solo',
            'departure_at' => now()->subHours(5),
            'expected_return_at' => now()->subHour(),
            'actual_returned_at' => now(),
            'status' => StudentPermission::STATUS_RETURNED,
            'is_late' => true,
        ]);

        TahfidzRecord::query()->create([
            'student_id' => $this->childOne->id,
            'record_date' => now()->toDateString(),
            'record_type' => 'ziyadah',
            'juz_number' => 30,
            'surah_name' => 'An-Nas',
            'ayah_start' => 1,
            'ayah_end' => 6,
            'quality_grade' => 'mumtaz',
        ]);

        $this->actingAs($this->pengasuh)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('450.000');

        $csvResponse = $this->actingAs($this->pengasuh)
            ->get(route('reports.export-csv'))
            ->assertOk();
        $csvBody = $csvResponse->getContent();
        $this->assertStringContainsString("'=HYPERLINK", $csvBody);

        $pdfResponse = $this->actingAs($this->pengasuh)
            ->get(route('reports.export-pdf'))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));

        // Unauthorized role cannot view or export reports
        $this->actingAs($this->waliUser)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($this->waliUser)->get(route('reports.export-csv'))->assertForbidden();

        // Direct unit check on formula escaping helper
        $reportService = app(OperationalReportService::class);
        $this->assertSame("'=CMD()", $reportService->escapeCsvCell('=CMD()'));
        $this->assertSame("'+SUM(1,2)", $reportService->escapeCsvCell('+SUM(1,2)'));
    }

    public function test_multi_child_guardian_sees_linked_children_only_and_is_blocked_from_stranger_idor(): void
    {
        $feeType = FeeType::query()->create([
            'code' => 'PRT-SYH',
            'name' => 'Syahriah Portal',
            'billing_cycle' => 'bulanan',
            'default_amount' => 300000,
        ]);

        $financeService = app(FinanceService::class);
        $ownInvoice = $financeService->issueInvoice([
            'student_id' => $this->childOne->id,
            'fee_type_id' => $feeType->id,
            'due_date' => now()->addDays(5)->toDateString(),
        ], $this->bendahara);
        $ownPayment = $financeService->recordPayment($ownInvoice, ['amount' => 300000, 'payment_method' => 'tunai'], $this->bendahara);

        $strangerInvoice = $financeService->issueInvoice([
            'student_id' => $this->strangerChild->id,
            'fee_type_id' => $feeType->id,
            'due_date' => now()->addDays(5)->toDateString(),
        ], $this->bendahara);
        $strangerPayment = $financeService->recordPayment($strangerInvoice, ['amount' => 300000, 'payment_method' => 'tunai'], $this->bendahara);

        // Guardian can view Child One and switch to Child Two
        $this->actingAs($this->waliUser)
            ->get(route('portal.operational.index', ['student' => $this->childOne->public_id]))
            ->assertOk()
            ->assertSee($this->childOne->full_name)
            ->assertSee($ownPayment->receipt_number);

        $this->actingAs($this->waliUser)
            ->get(route('portal.operational.index', ['student' => $this->childTwo->public_id]))
            ->assertOk()
            ->assertSee($this->childTwo->full_name);

        $this->actingAs($this->waliUser)
            ->get(route('portal.billing.index', ['student' => $this->childOne->public_id]))
            ->assertOk()->assertSee($ownPayment->receipt_number)->assertDontSee($strangerPayment->receipt_number);
        $this->get(route('portal.billing.index', ['student' => $this->childTwo->public_id]))
            ->assertOk()->assertDontSee($ownPayment->receipt_number)->assertSee('Belum ada tagihan');
        $this->get(route('portal.billing.index', ['student' => $this->strangerChild->public_id]))->assertForbidden();

        // Guardian can download Child One receipt PDF
        $ownReceipt = $this->actingAs($this->waliUser)
            ->get(route('portal.operational.receipt', $ownPayment))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $ownReceipt->headers->get('Content-Type'));

        // IDOR attempts against unlinked stranger child MUST return 403
        $this->actingAs($this->waliUser)
            ->get(route('portal.operational.index', ['student' => $this->strangerChild->public_id]))
            ->assertForbidden();

        $this->actingAs($this->waliUser)
            ->get(route('portal.operational.receipt', $strangerPayment))
            ->assertForbidden();
    }
}
