<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tahfidz_records', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('mentor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('record_date')->index();
            $table->string('record_type', 20);
            $table->unsignedTinyInteger('juz_number');
            $table->string('surah_name', 80);
            $table->unsignedSmallInteger('ayah_start');
            $table->unsignedSmallInteger('ayah_end');
            $table->string('quality_grade', 30);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('religious_activities', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('title', 160);
            $table->string('activity_type', 40);
            $table->date('activity_date')->index();
            $table->string('location', 120)->nullable();
            $table->foreignId('education_unit_id')->nullable()->constrained('education_units')->nullOnDelete();
            $table->foreignId('dormitory_building_id')->nullable()->constrained('dormitory_buildings')->nullOnDelete();
            $table->unsignedInteger('participant_count')->default(0);
            $table->text('summary')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('religious_activities');
        Schema::dropIfExists('tahfidz_records');
    }
};
