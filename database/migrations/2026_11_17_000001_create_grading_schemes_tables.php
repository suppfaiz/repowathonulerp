<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('grading_schemes', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('education_unit_id')->constrained('education_units')->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->string('track', 20)->nullable();
            $table->decimal('passing_score', 5, 2)->default(75.00);
            $table->boolean('is_active')->default(false)->index();
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['education_unit_id', 'track', 'is_active'], 'gs_unit_track_active_idx');
        });

        Schema::create('assessment_components', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('grading_scheme_id')->constrained('grading_schemes')->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('name', 80);
            $table->unsignedTinyInteger('weight_percent');
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['grading_scheme_id', 'code'], 'ac_scheme_code_unique');
        });

        Schema::create('grading_predicates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('grading_scheme_id')->constrained('grading_schemes')->cascadeOnDelete();
            $table->string('letter', 5);
            $table->decimal('min_score', 5, 2);
            $table->decimal('max_score', 5, 2);
            $table->string('description', 120);
            $table->unsignedTinyInteger('sort_order')->default(1);
            $table->timestamps();

            $table->unique(['grading_scheme_id', 'letter'], 'gp_scheme_letter_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_predicates');
        Schema::dropIfExists('assessment_components');
        Schema::dropIfExists('grading_schemes');
    }
};
