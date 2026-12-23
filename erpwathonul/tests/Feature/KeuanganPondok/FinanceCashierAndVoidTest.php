<?php

namespace Tests\Feature\KeuanganPondok;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\SystemSettingsAudit\Models\AuditLog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceCashierAndVoidTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->bendahara = $this->makeUserWithRole('bendahara', 'bendahara-test@wathonul.test');

        $unit = EducationUnit::query()->firstOrFail();
        $this->student = Student::factory()->create([
            'education_unit_id' => $unit->id,
            'status' => 'aktif',
        ]);
    }

    private function makeUserWithRole(string $roleSlug, ?string $email = null): User
    {
        $user = User::factory()->create($email ? ['email' => $email] : []);
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user->fresh('roles');
    }

    public function test_bendahara_can_issue_discounted_invoice_collect_partial_and_full_payment_download_pdf_and_void_safely(): void
    {
        $this->actingAs($this->bendahara)
            ->post(route('finance.fee-types.store'), [
                'code' => 'SYH-TEST',
                'name' => 'Syahriah Bulanan',
                'billing_cycle' => 'bulanan',
                'default_amount' => 500000,
                'is_active' => true,
            ])
            ->assertRedirect(route('finance.index'));

        $feeType = FeeType::query()->where('code', 'SYH-TEST')->firstOrFail();

        $this->actingAs($this->bendahara)
            ->post(route('finance.invoices.store'), [
                'student_id' => $this->student->id,
                'fee_type_id' => $feeType->id,
                'billing_period' => 'Nov 2026',
                'due_date' => now()->subDays(2)->toDateString(),
                'discount_amount' => 100000,
                'discount_note' => 'Beasiswa Prestasi',
            ])
            ->assertRedirect();

        $invoice = StudentInvoice::query()->where('student_id', $this->student->id)->firstOrFail();
        $this->assertSame('400000.00', $invoice->net_amount);
        $this->assertSame(StudentInvoice::STATUS_UNPAID, $invoice->status);
        $this->assertTrue($invoice->is_overdue);

        // Reject overpayment exceeding remaining balance
        $this->actingAs($this->bendahara)
            ->post(route('finance.payments.store', $invoice), [
                'amount' => 450000,
                'payment_method' => 'tunai',
            ])
            ->assertSessionHasErrors('amount');

        // Partial payment 250.000
        $this->actingAs($this->bendahara)
            ->post(route('finance.payments.store', $invoice), [
                'amount' => 250000,
                'payment_method' => 'tunai',
            ])
            ->assertRedirect(route('finance.invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame('250000.00', $invoice->paid_amount);
        $this->assertSame(StudentInvoice::STATUS_PARTIAL, $invoice->status);
        $this->assertSame(150000.0, $invoice->remaining_balance);

        // Settle remaining 150.000
        $this->actingAs($this->bendahara)
            ->post(route('finance.payments.store', $invoice), [
                'amount' => 150000,
                'payment_method' => 'transfer_manual',
                'reference_number' => 'BANK-7788',
            ])
            ->assertRedirect(route('finance.invoices.show', $invoice));

        $invoice->refresh();
        $this->assertSame(StudentInvoice::STATUS_PAID, $invoice->status);
        $this->assertSame(0.0, $invoice->remaining_balance);

        $lastPayment = PaymentTransaction::query()
            ->where('student_invoice_id', $invoice->id)
            ->latest('id')
            ->firstOrFail();

        // Stream PDF Receipt
        $pdfResponse = $this->actingAs($this->bendahara)
            ->get(route('finance.payments.receipt', $lastPayment))
            ->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));

        // Void the 150.000 payment safely with audit reason
        $this->actingAs($this->bendahara)
            ->post(route('finance.payments.void', $lastPayment), [
                'void_reason' => 'Salah nominal transfer terinput',
            ])
            ->assertRedirect(route('finance.invoices.show', $invoice));

        $invoice->refresh();
        $lastPayment->refresh();
        $this->assertSame(PaymentTransaction::STATUS_VOIDED, $lastPayment->status);
        $this->assertSame('250000.00', $invoice->paid_amount);
        $this->assertSame(StudentInvoice::STATUS_PARTIAL, $invoice->status);

        $this->assertTrue(AuditLog::query()->where('event', 'finance.payment_voided')->exists());
    }

    public function test_non_finance_roles_cannot_collect_payments_or_issue_invoices(): void
    {
        $guru = $this->makeUserWithRole('guru-ustaz');

        $santriUser = $this->makeUserWithRole('santri');

        $feeType = FeeType::query()->create([
            'code' => 'ASM-01',
            'name' => 'Iuran Asrama',
            'billing_cycle' => 'bulanan',
            'default_amount' => 200000,
        ]);

        $invoice = StudentInvoice::query()->create([
            'invoice_number' => 'INV-RBAC-001',
            'student_id' => $this->student->id,
            'fee_type_id' => $feeType->id,
            'due_date' => now()->addDays(7)->toDateString(),
            'gross_amount' => 200000,
            'discount_amount' => 0,
            'net_amount' => 200000,
            'paid_amount' => 0,
            'status' => StudentInvoice::STATUS_UNPAID,
        ]);

        $this->actingAs($guru)->get(route('finance.index'))->assertForbidden();
        $this->actingAs($guru)->post(route('finance.payments.store', $invoice), [
            'amount' => 100000,
            'payment_method' => 'tunai',
        ])->assertForbidden();

        $this->actingAs($santriUser)->post(route('finance.payments.store', $invoice), [
            'amount' => 100000,
            'payment_method' => 'tunai',
        ])->assertForbidden();
    }
}
