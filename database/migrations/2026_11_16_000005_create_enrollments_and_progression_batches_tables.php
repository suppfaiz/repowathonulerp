<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('academic_progression_batches', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('source_academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('target_academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('education_unit_id')->constrained('education_units')->restrictOnDelete();
            $table->foreignId('source_classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->foreignId('target_classroom_id')->nullable()->constrained('classrooms')->nullOnDelete();
            $table->string('action_type', 20);
            $table->unsignedInteger('total_processed')->default(0);
            $table->unsignedInteger('promoted_count')->default(0);
            $table->unsignedInteger('retained_count')->default(0);
            $table->unsignedInteger('graduated_count')->default(0);
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('executed_at');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('student_enrollments', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('education_unit_id')->constrained('education_units')->restrictOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete();
            $table->foreignId('progression_batch_id')->nullable()->constrained('academic_progression_batches')->nullOnDelete();
            $table->string('status', 20)->default('aktif');
            $table->string('active_track_key', 80)->nullable()->unique();
            $table->date('started_at');
            $table->date('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['classroom_id', 'status'], 'enrollments_classroom_status_idx');
            $table->index(['student_id', 'academic_year_id'], 'enrollments_student_year_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('academic_progression_batches');
    }
};
