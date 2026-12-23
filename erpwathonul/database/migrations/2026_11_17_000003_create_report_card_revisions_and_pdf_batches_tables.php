<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('report_card_revisions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('report_card_id')->constrained('report_cards')->cascadeOnDelete();
            $table->foreignId('subject_score_id')->nullable()->constrained('subject_scores')->nullOnDelete();
            $table->foreignId('assessment_component_id')->nullable()->constrained('assessment_components')->nullOnDelete();
            $table->unsignedInteger('revision_number');
            $table->string('field_label', 120);
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('reason');
            $table->foreignId('revised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revised_at');
            $table->timestamps();

            $table->index(['report_card_id', 'revision_number'], 'rcr_card_rev_idx');
        });

        Schema::create('report_card_pdf_batches', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained('semesters')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedTinyInteger('chunk_size')->default(5);
            $table->unsignedInteger('total_count')->default(0);
            $table->unsignedInteger('processed_count')->default(0);
            $table->unsignedBigInteger('last_processed_report_card_id')->default(0);
            $table->string('archive_path', 255)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['classroom_id', 'semester_id', 'status'], 'rcpb_classroom_semester_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_card_pdf_batches');
        Schema::dropIfExists('report_card_revisions');
    }
};
