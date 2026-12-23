<?php

namespace Tests\Feature\PpdbOnline;

use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbWave;
use App\Modules\PpdbOnline\Services\PpdbPublicRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbStatusLookupAndRevisionTest extends TestCase
{
    use RefreshDatabase;

    private PpdbApplicant $applicant;

    private string $trackingPin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $unit = EducationUnit::factory()->create(['code' => 'MTs']);
        $year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        PpdbWave::create([
            'academic_year_id' => $year->id,
            'code' => 'W1',
            'name' => 'Gelombang 1',
            'start_date' => now()->subDays(1)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'is_active' => true,
        ]);

        $created = app(PpdbPublicRegistrationService::class)->submitApplication([
            'education_unit_id' => $unit->id,
            'full_name' => 'Umar Calon Santri',
            'gender' => 'L',
            'birth_place' => 'Cirebon',
            'birth_date' => '2014-03-03',
            'address_line' => 'Jl. Rahasia Alamat No. 99',
            'city' => 'Cirebon',
            'province' => 'Jawa Barat',
            'guardian_name' => 'Bapak Umar',
            'guardian_relationship' => 'ayah',
            'guardian_phone' => '08190000009',
        ], [
            'kk' => UploadedFile::fake()->createWithContent('kk.pdf', '%PDF-1.4 old-kk'),
            'akta_kelahiran' => UploadedFile::fake()->createWithContent('akta.pdf', '%PDF-1.4 old-akta'),
        ]);

        $this->applicant = $created['applicant'];
        $this->trackingPin = $created['tracking_pin'];
    }

    public function test_full_wave_hides_registration_but_keeps_tracking_available_until_a_place_opens(): void
    {
        $this->applicant->wave->update(['quota' => 1]);
        foreach (['/', '/ppdb', '/ppdb/daftar'] as $url) {
            $response = $this->get($url)->assertOk()->assertSee('Kuota gelombang ini sudah penuh')
                ->assertDontSee('action="'.route('ppdb.public.submit').'"', false)
                ->assertSee(route('ppdb.public.status'));
            $this->assertStringNotContainsString('href="'.route('ppdb.public.form').'"', str($response->getContent())->after('<body')->toString());
        }

        $this->applicant->update(['status' => PpdbApplicant::STATUS_REJECTED]);
        $this->get('/')->assertOk()->assertSee('Daftar Santri Baru');
        $this->get('/ppdb/daftar')->assertOk()->assertSee('name="full_name"', false);
    }

    public function test_end_session_removes_tracking_and_receipt_without_clearing_other_session_data(): void
    {
        $this->withSession([
            'ppdb_receipt' => ['tracking_pin' => $this->trackingPin],
            'ppdb_tracked_public_id' => $this->applicant->public_id,
            'other' => 'keep',
        ])->post(route('ppdb.public.end-session'))
            ->assertRedirect(route('ppdb.public.landing'))
            ->assertSessionMissing('ppdb_receipt')
            ->assertSessionMissing('ppdb_tracked_public_id')
            ->assertSessionHas('other', 'keep');

        $this->get(route('ppdb.public.receipt'))->assertRedirect(route('ppdb.public.landing'));
        $this->get(route('ppdb.public.status'))->assertOk()->assertDontSee($this->applicant->full_name);
    }

    public function test_invalid_pin_returns_uniform_error_without_exposing_applicant_data(): void
    {
        $this->from(route('ppdb.public.status'))
            ->post(route('ppdb.public.status.check'), [
                'registration_number' => $this->applicant->registration_number,
                'tracking_pin' => 'WRONG1',
            ])
            ->assertRedirect(route('ppdb.public.status'))
            ->assertSessionHasErrors('lookup');

        $this->get(route('ppdb.public.status'))
            ->assertOk()
            ->assertSee('tidak cocok')
            ->assertDontSee('Umar Calon Santri')
            ->assertDontSee('Jl. Rahasia Alamat');
    }

    public function test_valid_lookup_and_conditional_revision_reupload_when_needs_revision(): void
    {
        // Initially pending: cannot reupload revision documents
        $this->post(route('ppdb.public.status.check'), [
            'registration_number' => $this->applicant->registration_number,
            'tracking_pin' => $this->trackingPin,
        ])->assertRedirect(route('ppdb.public.status'));

        $this->get(route('ppdb.public.status'))
            ->assertOk()
            ->assertSee('Umar Calon Santri')
            ->assertSee('Menunggu Verifikasi Berkas');

        $newKk = UploadedFile::fake()->createWithContent('kk-baru.pdf', '%PDF-1.4 new-kk');

        $this->from(route('ppdb.public.status'))
            ->post(route('ppdb.public.documents.reupload'), [
                'documents' => ['kk' => $newKk],
            ])
            ->assertSessionHasErrors('documents');

        // Panitia requests revision
        $this->applicant->update([
            'status' => PpdbApplicant::STATUS_NEEDS_REVISION,
            'review_notes' => 'Foto KK kurang jelas, mohon unggah ulang.',
        ]);

        $this->get(route('ppdb.public.status'))
            ->assertOk()
            ->assertSee('Foto KK kurang jelas')
            ->assertSee('Unggah Ulang Berkas Perbaikan');

        $this->post(route('ppdb.public.documents.reupload'), [
            'documents' => ['kk' => $newKk],
        ])->assertRedirect(route('ppdb.public.status'));

        $this->assertSame(PpdbApplicant::STATUS_PENDING, $this->applicant->fresh()->status);
    }
}
