<?php

namespace Tests\Feature\PpdbOnline;

use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\PpdbOnline\Models\PpdbApplicant;
use App\Modules\PpdbOnline\Models\PpdbApplicantDocument;
use App\Modules\PpdbOnline\Models\PpdbWave;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicPpdbRegistrationAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private EducationUnit $unit;

    private AcademicYear $year;

    private PpdbWave $wave;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unit = EducationUnit::factory()->create(['code' => 'MTs', 'name' => 'Madrasah Tsanawiyah']);
        $this->year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        $this->wave = PpdbWave::create([
            'academic_year_id' => $this->year->id,
            'code' => 'WAVE-1',
            'name' => 'Gelombang 1 PPDB',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(30)->toDateString(),
            'quota' => 50,
            'is_active' => true,
        ]);
    }

    public function test_home_and_registration_use_the_same_wave_and_hide_links_when_closed(): void
    {
        $secondWave = $this->wave->replicate(['public_id']);
        $secondWave->fill([
            'code' => 'WAVE-2',
            'name' => 'Gelombang Reguler Kedua',
            'start_date' => now()->subDays(4)->toDateString(),
            'quota' => null,
        ])->save();

        foreach (['/', '/ppdb', '/ppdb/daftar'] as $url) {
            $response = $this->get($url)->assertOk()->assertSee($secondWave->name)
                ->assertDontSee($this->wave->name);
            $attribute = $url === '/ppdb/daftar' ? 'action' : 'href';
            $response->assertSee($attribute.'="'.route('ppdb.public.form').'"', false);
        }

        PpdbWave::query()->update(['end_date' => now()->subDay()]);
        foreach (['/', '/ppdb', '/ppdb/daftar'] as $url) {
            $response = $this->get($url)->assertOk()->assertSee('belum dibuka')
                ->assertDontSee('action="'.route('ppdb.public.submit').'"', false)->assertSee(route('ppdb.public.status'));
            $this->assertStringNotContainsString('href="'.route('ppdb.public.form').'"', str($response->getContent())->after('<body')->toString());
        }
    }

    public function test_inactive_units_are_unavailable_even_when_submitted_from_a_stale_form(): void
    {
        $this->unit->update(['is_active' => false]);

        foreach (['/', '/ppdb', '/ppdb/daftar'] as $url) {
            $response = $this->get($url)->assertOk()->assertSee('Belum ada unit pendidikan')
                ->assertDontSee('action="'.route('ppdb.public.submit').'"', false);
            $this->assertStringNotContainsString('href="'.route('ppdb.public.form').'"', str($response->getContent())->after('<body')->toString());
        }

        $this->post(route('ppdb.public.submit'), ['education_unit_id' => $this->unit->id])
            ->assertSessionHasErrors('education_unit_id');
    }

    public function test_public_registration_stores_applicant_hashed_pin_and_private_documents(): void
    {
        Storage::fake('local');

        $kkPdf = UploadedFile::fake()->createWithContent('kk.pdf', '%PDF-1.4 dummy-kk-content');
        $aktaPdf = UploadedFile::fake()->createWithContent('akta.pdf', '%PDF-1.4 dummy-akta-content');
        $photo = UploadedFile::fake()->image('foto.jpg', 300, 400);

        $response = $this->post(route('ppdb.public.submit'), [
            'website_hp' => '',
            'education_unit_id' => $this->unit->id,
            'full_name' => 'Ahmad Santri Baru',
            'nik' => '3201010101010001',
            'gender' => 'L',
            'birth_place' => 'Bandung',
            'birth_date' => '2014-05-12',
            'address_line' => 'Jl. Pesantren No. 10',
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'guardian_name' => 'H. Abdullah',
            'guardian_relationship' => 'ayah',
            'guardian_phone' => '081234567890',
            'documents' => [
                'kk' => $kkPdf,
                'akta_kelahiran' => $aktaPdf,
                'pas_foto' => $photo,
            ],
        ]);

        $response->assertRedirect(route('ppdb.public.receipt'));

        $receipt = session('ppdb_receipt');
        $this->assertNotEmpty($receipt['registration_number']);
        $this->assertSame(6, strlen($receipt['tracking_pin']));

        $this->get(route('ppdb.public.receipt'))
            ->assertOk()
            ->assertSee($receipt['registration_number'])
            ->assertSee($receipt['tracking_pin']);

        $applicant = PpdbApplicant::query()->where('registration_number', $receipt['registration_number'])->firstOrFail();
        $this->assertTrue(Hash::check($receipt['tracking_pin'], $applicant->tracking_pin_hash));
        $this->assertCount(3, $applicant->documents);

        foreach ($applicant->documents as $doc) {
            Storage::disk('local')->assertExists($doc->file_path);
            $this->assertFileDoesNotExist(public_path($doc->file_path));
        }

        // Unauthenticated visitors cannot download PPDB applicant documents
        $firstDoc = PpdbApplicantDocument::query()->firstOrFail();
        $this->get('/admin/ppdb/documents/'.$firstDoc->public_id.'/download')->assertRedirect('/login');
    }

    public function test_disguised_script_upload_honeypot_and_closed_wave_are_rejected(): void
    {
        Storage::fake('local');

        $spoofedPdf = UploadedFile::fake()->createWithContent('evil.pdf', '<?php phpinfo(); ?>');
        $validAkta = UploadedFile::fake()->createWithContent('akta.pdf', '%PDF-1.4 valid');

        $this->from(route('ppdb.public.form'))
            ->post(route('ppdb.public.submit'), [
                'education_unit_id' => $this->unit->id,
                'full_name' => 'Test Spoof',
                'gender' => 'L',
                'birth_place' => 'Garut',
                'birth_date' => '2014-01-01',
                'address_line' => 'Jl. Test',
                'city' => 'Garut',
                'province' => 'Jawa Barat',
                'guardian_name' => 'Wali Test',
                'guardian_relationship' => 'ayah',
                'guardian_phone' => '08120000001',
                'documents' => [
                    'kk' => $spoofedPdf,
                    'akta_kelahiran' => $validAkta,
                ],
            ])
            ->assertSessionHasErrors('documents.kk');

        $this->assertDatabaseCount('ppdb_applicants', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('ppdb/documents'));

        // Honeypot trigger
        $this->from(route('ppdb.public.form'))
            ->post(route('ppdb.public.submit'), [
                'website_hp' => 'https://spam.bot',
                'education_unit_id' => $this->unit->id,
                'full_name' => 'Bot',
                'gender' => 'L',
                'birth_place' => 'X',
                'birth_date' => '2014-01-01',
                'address_line' => 'X',
                'city' => 'X',
                'province' => 'X',
                'guardian_name' => 'X',
                'guardian_relationship' => 'ayah',
                'guardian_phone' => '08120000002',
                'documents' => [
                    'kk' => $validAkta,
                    'akta_kelahiran' => $validAkta,
                ],
            ])
            ->assertSessionHasErrors('website_hp');

        // Closed wave blocks submission cleanly
        $this->wave->update(['is_active' => false]);
        $this->get(route('ppdb.public.form'))->assertOk()->assertSee('belum dibuka');
        $this->from(route('ppdb.public.form'))
            ->post(route('ppdb.public.submit'), [
                'education_unit_id' => $this->unit->id,
                'full_name' => 'Closed Test',
                'gender' => 'L',
                'birth_place' => 'Garut',
                'birth_date' => '2014-01-01',
                'address_line' => 'Jl. Test',
                'city' => 'Garut',
                'province' => 'Jawa Barat',
                'guardian_name' => 'Wali Test',
                'guardian_relationship' => 'ayah',
                'guardian_phone' => '08120000003',
                'documents' => [
                    'kk' => $validAkta,
                    'akta_kelahiran' => $validAkta,
                ],
            ])
            ->assertSessionHasErrors('wave');
    }
}
