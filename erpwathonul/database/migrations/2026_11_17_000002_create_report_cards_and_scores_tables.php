<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('report_cards', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('education_unit_id')->constrained('education_units')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('grading_scheme_id')->nullable()->constrained('grading_schemes')->nullOnDelete();
            $table->string('status', 20)->default('draft')->index();
            $table->string('document_number', 60)->nullable()->unique();
            $table->string('verification_token', 64)->nullable()->unique();
            $table->unsignedSmallInteger('sick_days')->default(0);
            $table->unsignedSmallInteger('excused_days')->default(0);
            $table->unsignedSmallInteger('unexcused_days')->default(0);
            $table->string('conduct_grade', 30)->nullable();
            $table->text('conduct_notes')->nullable();
            $table->text('homeroom_notes')->nullable();
            $table->decimal('final_average', 5, 2)->nullable();
            $table->unsignedInteger('revision_number')->default(0);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('last_revised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_revised_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_enrollment_id', 'semester_id'], 'rc_enrollment_semester_unique');
            $table->index(['classroom_id', 'semester_id', 'status'], 'rc_classroom_semester_status_idx');
            $table->index(['student_id', 'status'], 'rc_student_status_idx');
        });

        Schema::create('subject_scores', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('report_card_id')->constrained('report_cards')->cascadeOnDelete();
            $table->foreignId('teaching_assignment_id')->constrained('teaching_assignments')->restrictOnDelete();
            $table->foreignId('student_enrollment_id')->constrained('student_enrollments')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->foreignId('grading_scheme_id')->constrained('grading_schemes')->restrictOnDelete();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->string('predicate_letter', 5)->nullable();
            $table->string('predicate_description', 120)->nullable();
            $table->text('competency_notes')->nullable();
            $table->boolean('is_submitted')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_enrollment_id', 'subject_id', 'semester_id'], 'ss_enrollment_subject_sem_unique');
            $table->index(['teaching_assignment_id', 'semester_id'], 'ss_assignment_semester_idx');
        });

        Schema::create('subject_component_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subject_score_id')->constrained('subject_scores')->cascadeOnDelete();
            $table->foreignId('assessment_component_id')->constrained('assessment_components')->restrictOnDelete();
            $table->decimal('score', 5, 2);
            $table->unsignedTinyInteger('weight_percent_snapshot');
            $table->timestamps();

            $table->unique(['subject_score_id', 'assessment_component_id'], 'scs_score_component_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_component_scores');
        Schema::dropIfExists('subject_scores');
        Schema::dropIfExists('report_cards');
    }
};
