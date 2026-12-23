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
use App\Modules\RaporOnline\Models\AssessmentComponent;
use App\Modules\RaporOnline\Models\GradingScheme;
use App\Modules\RaporOnline\Models\ReportCard;
use App\Modules\RaporOnline\Models\SubjectScore;
use Database\Seeders\AcademicPermissionSeeder;
use Database\Seeders\ReportCardPermissionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherGradeEntryIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $teacherAUser;

    private TeachingAssignment $assignment7AFikih;

    private TeachingAssignment $assignment7BMath;

    private StudentEnrollment $enrollment7A;

    private StudentEnrollment $enrollment7B;

    /** @var array<string, AssessmentComponent> */
    private array $components;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->seed(AcademicPermissionSeeder::class);
        $this->seed(ReportCardPermissionSeeder::class);

        $unit = EducationUnit::factory()->create(['code' => 'MTs']);

        $scheme = GradingScheme::create([
            'education_unit_id' => $unit->id,
            'code' => 'MTS-2026',
            'name' => 'Skema MTs 2026',
            'passing_score' => 75.00,
            'is_active' => true,
        ]);
        $tgs = $scheme->components()->create(['code' => 'TGS', 'name' => 'Tugas', 'weight_percent' => 30, 'sort_order' => 1]);
        $pts = $scheme->components()->create(['code' => 'PTS', 'name' => 'PTS', 'weight_percent' => 30, 'sort_order' => 2]);
        $pas = $scheme->components()->create(['code' => 'PAS', 'name' => 'PAS', 'weight_percent' => 40, 'sort_order' => 3]);
        $this->components = ['TGS' => $tgs, 'PTS' => $pts, 'PAS' => $pas];

        $scheme->predicates()->createMany([
            ['letter' => 'A', 'min_score' => 90, 'max_score' => 100, 'description' => 'Sangat Baik', 'sort_order' => 1],
            ['letter' => 'B', 'min_score' => 80, 'max_score' => 89.99, 'description' => 'Baik', 'sort_order' => 2],
            ['letter' => 'C', 'min_score' => 70, 'max_score' => 79.99, 'description' => 'Cukup', 'sort_order' => 3],
            ['letter' => 'D', 'min_score' => 0, 'max_score' => 69.99, 'description' => 'Perlu Bimbingan', 'sort_order' => 4],
        ]);

        $year = AcademicYear::create([
            'code' => '2026-2027',
            'name' => 'TA 2026/2027',
            'start_date' => '2026-07-01',
            'end_date' => '2027-06-30',
            'is_active' => true,
        ]);
        $semester = Semester::create([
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
            'code' => 'K-MTS',
            'name' => 'Kurikulum MTs',
            'track' => 'formal',
            'effective_year' => 2026,
            'is_active' => true,
        ]);
        $fikih = Subject::create([
            'curriculum_id' => $curriculum->id,
            'education_unit_id' => $unit->id,
            'code' => 'FIQ-7',
            'name' => 'Fikih',
            'category' => 'diniyah',
            'is_active' => true,
        ]);
        $math = Subject::create([
            'curriculum_id' => $curriculum->id,
            'education_unit_id' => $unit->id,
            'code' => 'MTK-7',
            'name' => 'Matematika',
            'category' => 'umum',
            'is_active' => true,
        ]);

        $guruRole = Role::query()->where('slug', 'guru-ustaz')->firstOrFail();

        $this->teacherAUser = User::factory()->create(['is_active' => true]);
        $this->teacherAUser->roles()->attach($guruRole->id);
        $staffA = StaffMember::factory()->create(['user_id' => $this->teacherAUser->id, 'full_name' => 'Ustaz Ahmad']);
        $teacherA = Teacher::create(['staff_member_id' => $staffA->id, 'primary_education_unit_id' => $unit->id, 'is_tahfidz_mentor' => false]);

        $teacherBUser = User::factory()->create(['is_active' => true]);
        $teacherBUser->roles()->attach($guruRole->id);
        $staffB = StaffMember::factory()->create(['user_id' => $teacherBUser->id, 'full_name' => 'Ustazah Fatimah']);
        $teacherB = Teacher::create(['staff_member_id' => $staffB->id, 'primary_education_unit_id' => $unit->id, 'is_tahfidz_mentor' => false]);

        $class7A = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'code' => '7A',
            'name' => 'Kelas 7A',
            'grade_level' => '7',
            'grade_order' => 7,
            'is_active' => true,
        ]);
        $class7B = Classroom::create([
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'code' => '7B',
            'name' => 'Kelas 7B',
            'grade_level' => '7',
            'grade_order' => 7,
            'is_active' => true,
        ]);

        $this->assignment7AFikih = TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $class7A->id,
            'subject_id' => $fikih->id,
            'teacher_id' => $teacherA->id,
            'is_active' => true,
        ]);
        $this->assignment7BMath = TeachingAssignment::create([
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'classroom_id' => $class7B->id,
            'subject_id' => $math->id,
            'teacher_id' => $teacherB->id,
            'is_active' => true,
        ]);

        $student7A = Student::factory()->create(['education_unit_id' => $unit->id, 'full_name' => 'Zaid Kelas 7A']);
        $this->enrollment7A = StudentEnrollment::create([
            'student_id' => $student7A->id,
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $class7A->id,
            'status' => StudentEnrollment::STATUS_ACTIVE,
            'active_track_key' => StudentEnrollment::makeActiveTrackKey($student7A->id, $year->id, $unit->id),
            'started_at' => '2026-07-01',
        ]);

        $student7B = Student::factory()->create(['education_unit_id' => $unit->id, 'full_name' => 'Bakr Kelas 7B']);
        $this->enrollment7B = StudentEnrollment::create([
            'student_id' => $student7B->id,
            'academic_year_id' => $year->id,
            'education_unit_id' => $unit->id,
            'classroom_id' => $class7B->id,
            'status' => StudentEnrollment::STATUS_ACTIVE,
            'active_track_key' => StudentEnrollment::makeActiveTrackKey($student7B->id, $year->id, $unit->id),
            'started_at' => '2026-07-01',
        ]);
    }

    public function test_teacher_cannot_view_or_enter_scores_for_unassigned_class_or_subject(): void
    {
        $this->actingAs($this->teacherAUser)
            ->get(route('report-cards.grading.index'))
            ->assertOk()
            ->assertSee('Kelas 7A')
            ->assertSee('Fikih')
            ->assertDontSee('Kelas 7B')
            ->assertDontSee('Matematika');

        $this->actingAs($this->teacherAUser)
            ->post(route('report-cards.grading.save', $this->assignment7BMath), [
                'rows' => [
                    [
                        'student_enrollment_id' => $this->enrollment7B->id,
                        'scores' => [
                            $this->components['TGS']->id => 80,
                            $this->components['PTS']->id => 85,
                            $this->components['PAS']->id => 90,
                        ],
                    ],
                ],
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('subject_scores', 0);
    }

    public function test_component_score_out_of_0_to_100_range_is_rejected(): void
    {
        $this->actingAs($this->teacherAUser)
            ->from(route('report-cards.grading.index'))
            ->post(route('report-cards.grading.save', $this->assignment7AFikih), [
                'rows' => [
                    [
                        'student_enrollment_id' => $this->enrollment7A->id,
                        'scores' => [
                            $this->components['TGS']->id => -5,
                            $this->components['PTS']->id => 105,
                            $this->components['PAS']->id => 85,
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors([
                'rows.0.scores.'.$this->components['TGS']->id,
                'rows.0.scores.'.$this->components['PTS']->id,
            ]);

        $this->assertDatabaseCount('subject_scores', 0);
    }

    public function test_valid_grade_entry_calculates_weighted_score_predicate_submits_and_writes_audit_log(): void
    {
        $this->actingAs($this->teacherAUser)
            ->post(route('report-cards.grading.save', $this->assignment7AFikih), [
                'rows' => [
                    [
                        'student_enrollment_id' => $this->enrollment7A->id,
                        'competency_notes' => 'Menguasai bab thaharah dan shalat dengan baik.',
                        'scores' => [
                            $this->components['TGS']->id => 80,
                            $this->components['PTS']->id => 90,
                            $this->components['PAS']->id => 85,
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $subjectScore = SubjectScore::query()->firstOrFail();
        $this->assertEquals(85.00, (float) $subjectScore->final_score);
        $this->assertSame('B', $subjectScore->predicate_letter);
        $this->assertFalse($subjectScore->is_submitted);

        $this->actingAs($this->teacherAUser)
            ->post(route('report-cards.grading.submit', $this->assignment7AFikih))
            ->assertRedirect();

        $this->assertTrue($subjectScore->fresh()->is_submitted);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'subject_score.saved',
            'module' => 'report-cards',
            'auditable_id' => (string) $subjectScore->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'subject_score.batch_submitted',
            'module' => 'report-cards',
        ]);
    }

    public function test_teacher_cannot_modify_scores_after_report_card_is_verified_or_finalized(): void
    {
        // Save initial score
        $this->actingAs($this->teacherAUser)
            ->post(route('report-cards.grading.save', $this->assignment7AFikih), [
                'rows' => [
                    [
                        'student_enrollment_id' => $this->enrollment7A->id,
                        'scores' => [
                            $this->components['TGS']->id => 80,
                            $this->components['PTS']->id => 80,
                            $this->components['PAS']->id => 80,
                        ],
                    ],
                ],
            ])
            ->assertRedirect();

        $reportCard = ReportCard::query()->firstOrFail();
        $reportCard->update(['status' => ReportCard::STATUS_FINALIZED]);

        $this->actingAs($this->teacherAUser)
            ->from(route('report-cards.grading.index'))
            ->post(route('report-cards.grading.save', $this->assignment7AFikih), [
                'rows' => [
                    [
                        'student_enrollment_id' => $this->enrollment7A->id,
                        'scores' => [
                            $this->components['TGS']->id => 99,
                            $this->components['PTS']->id => 99,
                            $this->components['PAS']->id => 99,
                        ],
                    ],
                ],
            ])
            ->assertSessionHasErrors('rows');

        $this->assertEquals(80.00, (float) SubjectScore::query()->firstOrFail()->final_score);
    }
}
