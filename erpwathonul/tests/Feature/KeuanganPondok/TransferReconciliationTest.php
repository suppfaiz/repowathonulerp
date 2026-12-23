<?php

namespace Tests\Feature\KeuanganPondok;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Models\TransferSubmission;
use App\Modules\KeuanganPondok\Services\FinanceService;
use App\Modules\MasterDataSantri\Models\Guardian;
use App\Modules\MasterDataSantri\Models\Student;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransferReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private User $parent;
    private User $cashier;
    private StudentInvoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $this->parent = $this->account('wali-santri');
        $this->cashier = $this->account('bendahara');
        $child = Student::factory()->create();
        $guardian = Guardian::factory()->create(['user_id' => $this->parent->id]);
        $guardian->students()->attach($child->id, ['relationship_type' => 'ibu']);
        $this->invoice = app(FinanceService::class)->issueInvoice([
            'student_id' => $child->id, 'fee_type_id' => FeeType::firstOrFail()->id,
            'gross_amount' => 300000, 'due_date' => today()->addWeek()->toDateString(),
        ], $this->cashier);
    }

    private function account(string $slug): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::whereSlug($slug)->firstOrFail()->id);
        return $user;
    }

    private function bank(): void
    {
        $this->actingAs($this->account('super-administrator'))->put(route('finance.reconciliation.bank'), [
            'bank' => 'Bank Uji', 'number' => '00001234', 'holder' => 'Pesantren Uji',
        ])->assertSessionHasNoErrors();
    }

    private function data(): array
    {
        return [
            'amount' => 150000, 'transfer_date' => today()->toDateString(), 'sender_name' => 'Aminah',
            'destination_number' => '00001234', 'proof' => UploadedFile::fake()->image('bukti.png'),
        ];
    }

    private function send(): TransferSubmission
    {
        $this->actingAs($this->parent)->post(route('portal.billing.submit', $this->invoice), $this->data())
            ->assertSessionHasNoErrors()->assertRedirect();
        return TransferSubmission::latest('id')->firstOrFail();
    }

    private function approval(): array
    {
        return ['decision' => 'approve', 'bank_amount' => 150000, 'reference_number' => 'BANK-UJI-1', 'bank_date' => today()->toDateString()];
    }

    public function test_only_linked_parent_can_submit_and_only_cashier_can_check_private_proof(): void
    {
        $pay = route('portal.billing.pay', $this->invoice);
        $this->actingAs($this->parent)->get($pay)->assertOk()->assertSee('Rekening pondok belum tersedia');
        $this->post($pay, $this->data())->assertSessionHasErrors('proof');
        $this->actingAs($this->cashier)->put(route('finance.reconciliation.bank'), [])->assertForbidden();
        $this->bank();
        $this->actingAs($this->account('wali-santri'))->get($pay)->assertForbidden();
        $this->post($pay, $this->data())->assertForbidden();
        $this->actingAs($this->parent)->get($pay)->assertSee('00001234')->assertSee($this->invoice->invoice_number);
        $this->post($pay, ['amount' => 310000] + $this->data())->assertSessionHasErrors('amount');
        $this->post($pay, ['proof' => UploadedFile::fake()->createWithContent('fake.pdf', 'invalid')] + $this->data())
            ->assertSessionHasErrors('proof');
        $transfer = $this->send();
        $this->post($pay, $this->data())->assertSessionHasErrors('proof');
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('payment_transactions', 0);
        $this->get(route('finance.reconciliation.index'))->assertForbidden();
        $this->get(route('finance.reconciliation.proof', $transfer))->assertForbidden();
        $this->post(route('finance.reconciliation.review', $transfer), $this->approval())->assertForbidden();
        $this->actingAs($this->cashier)->get(route('finance.reconciliation.proof', $transfer))->assertDownload();
        $this->get(route('finance.reconciliation.index'))->assertOk()->assertSee($this->invoice->invoice_number);
    }

    public function test_bank_match_credits_once_and_rejected_proof_can_be_resubmitted(): void
    {
        $this->bank();
        $submission = $this->send();
        $url = route('finance.reconciliation.review', $submission);
        $this->actingAs($this->cashier)->post($url, ['decision' => 'reject'])->assertSessionHasErrors('reason');
        $this->post($url, ['decision' => 'reject', 'reason' => 'Foto terpotong'])->assertSessionHasNoErrors();
        $this->actingAs($this->parent)->get(route('portal.billing.index'))->assertSee('Foto terpotong');
        $next = $this->send();
        $url = route('finance.reconciliation.review', $next);
        $this->actingAs($this->cashier)->post($url, ['bank_amount' => 200000] + $this->approval())->assertSessionHasErrors('bank_amount');
        $this->assertEquals(0, $this->invoice->fresh()->paid_amount);
        $this->post($url, $this->approval())->assertSessionHasNoErrors();
        $this->post($url, $this->approval())->assertSessionHasErrors('decision');
        $this->assertSame('partial', $this->invoice->fresh()->status);
        $this->assertEquals(150000, $this->invoice->fresh()->remaining_balance);
        $this->actingAs($this->parent)->get(route('portal.billing.index'))->assertSee(PaymentTransaction::firstOrFail()->receipt_number);
        $last = $this->send();
        $url = route('finance.reconciliation.review', $last);
        $this->actingAs($this->cashier)->post($url, ['reference_number' => 'bank-uji-1'] + $this->approval())
            ->assertSessionHasErrors('reference_number');
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->post($url, ['reference_number' => 'BANK-UJI-2'] + $this->approval())->assertSessionHasNoErrors();
        $this->assertSame('paid', $this->invoice->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 2);
        $this->actingAs($this->parent)->post(route('portal.billing.submit', $this->invoice), $this->data())
            ->assertSessionHasErrors('amount');
    }
}
