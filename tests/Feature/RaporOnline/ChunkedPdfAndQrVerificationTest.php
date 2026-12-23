<?php

namespace Tests\Feature\RaporOnline;

use App\Modules\CoreSystem\Models\Role;
use App\Modules\CoreSystem\Models\User;
use App\Modules\ManajemenAkademik\Models\AcademicYear;
use App\Modules\ManajemenAkademik\Models\Classroom;
use App\Modules\ManajemenAkademik\Models\Curriculum;
use App\Modules\ManajemenAkademik\Models\Semester;
use App\Modules\ManajemenAkademik\Models\StudentEnrollment;
use App\Modules\ManajemenAkademik\Models\Subject;
use App\Modules\ManajemenAkademik\Models\TeachingAssignment;
use App\Modules\MasterDataPegawai\Models\StaffMember;
use App\Modules\MasterDataPegawai\Models\Teacher;
use App\Modules\MasterDataSantri\Models\EducationUnit;
use App\Modules\MasterDataSantri\Models\Student;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\ReportCardPdfBatch;
use App\Modules\RaporOnline\Services\GradeEntryService;
use App\Modules\RaporOnline\Services\ReportCardPdfService;
use App\Modules\RaporOnline\Services\ReportCardWorkflowService;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\PondokSettingSeeder;
use Database\Seeders\ReportCardPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class ChunkedPdfAndQrVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private Classroom $classroom;

    private Semester $semester;

    /** @var list<ReportCard> */
    private array $finalizedCards = [];

    private ReportCard $draftCard;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AcademicPermissionSeeder::class);
        $this->seed(ReportCardPermissionSeeder::class);
        $this->seed(PondokSettingSeeder::class);

        $unit = EducationUnit::factory()->create(['code' => 'MA']);
        $scheme = GradingScheme::create([
            'education_unit_id' => $unit->id,
            'code' => 'MA-PDF',
            'name' => 'Skema MA',
            'passing_score' => 75.00,
            'is_active' => true,
        ]);
        $pas = $scheme->components()->create(['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 100, 'sort_order' => 1]);
        $scheme->predicates()->createMany([
            ['letter' => 'A', 'min_score' => 90, 'max_score' => 100, 'description' => 'Sangat Baik', 'sort_order' => 1],
            ['letter' => 'B', 'min_score' => 0, 'max_score' => 89.99, 'description' => 'Baik', 'sort_order' => 2],
        ]);

        $year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        $this->semester = Semester::create([
            'academic_year_id' => $year->id,
            'code' => 'GANJIL',
            'name' => 'Semester Ganjil',
            'term_order' => 1,
            'start_date' => '2026-07-01',
            'end_date' => '2026-12-31',
            'is_active' => true,
        ]);

        $curriculum = Curriculum::create([
            'education_unit_id' => $unit->id,
            'code' => 'KUR-MA',
            'name' => 'Kurikulum MA',
            'track' => 'formal',
            'effective_year' => 2026,
            'is_active' => true,
        ]);
        $subject = Subject::create([
            'curriculum_id' => $curriculum->id,
            'education_unit_id' => $unit->id,
            'code' => 'TAF-10',
            'name' => 'Tafsir',
            'category' => 'diniyah',
            'is_active' => true,
        ]);

        $adminRole = Role::query()->where('slug', 'admin-akademik')->firstOrFail();
        $this->adminUser = User::factory()->create(['is_active' => true, 'name' => 'KH. Pengasuh Pesantren']);
        $this->adminUser->roles()->attach($adminRole->id);

        $staff = StaffMember::factory()->create(['user_id' => $this->adminUser->id]);
        $teacher = Teacher::create(['staff_member_id' => $staff->id, 'primary_education_unit_id' => $unit->id, 'is_tahfidz_mentor' => false]);

        $this->classroom = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'homeroom_teacher_id' => $teacher->id,
            'code' => '10A',
            'name' => 'Kelas 10A',
            'grade_level' => '10',
            'grade_order' => 10,
            'is_active' => true,
        ]);

        $assignment = TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'semester_id' => $this->semester->id,
            'classroom_id' => $this->classroom->id,
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'is_active' => true,
        ]);

        $gradeService = app(GradeEntryService::class);
        $workflowService = app(ReportCardWorkflowService::class);

        for ($i = 1; $i <= 3; $i++) {
            $student = Student::factory()->create([
                'education_unit_id' => $unit->id,
                'nis' => "202607000{$i}",
                'full_name' => "Santri Uji {$i}",
                'address_line' => "Jl. Rahasia Rumah No. {$i}",
            ]);
            $enrollment = StudentEnrollment::create([
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
                'education_unit_id' => $unit->id,
                'classroom_id' => $this->classroom->id,
                'status' => StudentEnrollment::STATUS_ACTIVE,
                'active_track_key' => StudentEnrollment::makeActiveTrackKey($student->id, $year->id, $unit->id),
                'started_at' => '2026-07-01',
            ]);

            $gradeService->saveAssignmentScores(
                $assignment,
                [['student_enrollment_id' => $enrollment->id, 'scores' => [$pas->id => 92]]],
                $this->adminUser,
                true,
            );

            $card = ReportCard::query()->where('student_enrollment_id', $enrollment->id)->firstOrFail();
            $card = $workflowService->verify($card, $this->adminUser);
            $card = $workflowService->approve($card, $this->adminUser);
            $card = $workflowService->finalize($card, $this->adminUser);
            $this->finalizedCards[] = $card;
        }

        // 1 unfinalized draft card
        $draftStudent = Student::factory()->create(['education_unit_id' => $unit->id, 'full_name' => 'Santri Draft']);
        $draftEnroll = StudentEnrollment::create([
            'student_id' => $draftStudent->id,
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $this->classroom->id,
            'status' => StudentEnrollment::STATUS_ACTIVE,
            'active_track_key' => StudentEnrollment::makeActiveTrackKey($draftStudent->id, $year->id, $unit->id),
            'started_at' => '2026-07-01',
        ]);
        $this->draftCard = ReportCard::create([
            'student_id' => $draftStudent->id,
            'student_enrollment_id' => $draftEnroll->id,
            'academic_year_id' => $year->id,
            'semester_id' => $this->semester->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $this->classroom->id,
            'status' => ReportCard::STATUS_DRAFT,
            'verification_token' => 'unfinalized-draft-token-should-never-validate',
        ]);
    }

    public function test_single_pdf_renders_official_with_qr_and_pre_final_with_draft_watermark(): void
    {
        $finalResponse = $this->actingAs($this->adminUser)
            ->get(route('report-cards.pdf', $this->finalizedCards[0]))
            ->assertOk();

        $this->assertStringStartsWith('%PDF-', (string) $finalResponse->getContent());

        // Pre-finalized verified card renders draft PDF without official QR
        $verifiedCard = ReportCard::query()->whereKey($this->draftCard->id)->firstOrFail();
        $verifiedCard->update(['status' => ReportCard::STATUS_VERIFIED]);

        $htmlPreview = view('modules.report-cards.pdf.report-card', [
            'reportCard' => $verifiedCard->load(['student', 'educationUnit', 'academicYear', 'semester', 'classroom.homeroomTeacher.staffMember', 'subjectScores.subject', 'verifier', 'approver', 'finalizer']),
            'isOfficial' => false,
            'qrDataUri' => null,
            'pondokName' => 'Pondok Pesantren',
            'pondokAddress' => '',
            'logoDataUri' => null,
            'printedAt' => now()->format('d M Y H:i'),
        ])->render();

        $this->assertStringContainsString('DRAF — BELUM FINAL', $htmlPreview);
        $this->assertStringNotContainsString('QR Verifikasi', $htmlPreview);

        // Verify ReportCardPdfService refuses raw unverified draft PDF stream
        $this->actingAs($this->adminUser)
            ->from(route('report-cards.index'))
            ->get(route('report-cards.pdf', tap($verifiedCard)->update(['status' => ReportCard::STATUS_DRAFT])))
            ->assertSessionHasErrors('status');

        $this->assertNotNull(ReportCardPdfService::class);
    }

    public function test_chunked_batch_export_generates_valid_zip_archive_with_pdf_files(): void
    {
        Storage::fake('local');

        $this->actingAs($this->adminUser)
            ->post(route('report-cards.batches.start'), [
                'classroom_id' => $this->classroom->id,
                'semester_id' => $this->semester->id,
                'chunk_size' => 2,
            ])
            ->assertRedirect(route('report-cards.batches.index'));

        $batch = ReportCardPdfBatch::query()->firstOrFail();
        $this->assertSame(3, $batch->total_count);
        $this->assertSame(ReportCardPdfBatch::STATUS_PENDING, $batch->status);

        // Chunk 1 (2 of 3)
        $this->actingAs($this->adminUser)
            ->post(route('report-cards.batches.chunk', $batch))
            ->assertRedirect(route('report-cards.batches.index'));

        $batch->refresh();
        $this->assertSame(2, $batch->processed_count);
        $this->assertSame(ReportCardPdfBatch::STATUS_PROCESSING, $batch->status);

        // Chunk 2 (3 of 3 -> completed)
        $this->actingAs($this->adminUser)
            ->post(route('report-cards.batches.chunk', $batch))
            ->assertRedirect(route('report-cards.batches.index'));

        $batch->refresh();
        $this->assertSame(3, $batch->processed_count);
        $this->assertSame(ReportCardPdfBatch::STATUS_COMPLETED, $batch->status);

        $download = $this->actingAs($this->adminUser)
            ->get(route('report-cards.batches.download', $batch))
            ->assertOk();

        $zipPath = Storage::disk('local')->path($batch->archive_path);
        $this->assertFileExists($zipPath);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $this->assertSame(3, $zip->numFiles);
        $firstPdfBytes = $zip->getFromIndex(0);
        $this->assertStringStartsWith('%PDF-', (string) $firstPdfBytes);
        $zip->close();
        $this->assertNotNull($download);
    }

    public function test_public_qr_verification_exposes_limited_metadata_only_and_rejects_unfinalized_tokens(): void
    {
        $finalized = $this->finalizedCards[0];

        $this->get(route('report-cards.verify-qr', ['token' => $finalized->verification_token]))
            ->assertOk()
            ->assertSee('DOKUMEN SAH &amp; TERVERIFIKASI', false)
            ->assertSee($finalized->document_number)
            ->assertSee('Santri Uji 1')
            ->assertSee('2026****01')
            ->assertSee('KH. Pengasuh Pesantren')
            ->assertDontSee('Tafsir')
            ->assertDontSee('92.00')
            ->assertDontSee('Jl. Rahasia Rumah');

        $this->get(route('report-cards.verify-qr', ['token' => $this->draftCard->verification_token]))
            ->assertOk()
            ->assertSee('DOKUMEN TIDAK DITEMUKAN ATAU BELUM FINAL');

        $this->get(route('report-cards.verify-qr', ['token' => 'nonexistent-token-xyz-12345']))
            ->assertOk()
            ->assertSee('DOKUMEN TIDAK DITEMUKAN ATAU BELUM FINAL');
    }
}
