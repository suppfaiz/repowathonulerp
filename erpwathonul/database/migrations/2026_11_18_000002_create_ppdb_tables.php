<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('ppdb_waves', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('code', 40)->unique();
            $table->string('name', 140);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('quota')->nullable();
            $table->decimal('registration_fee', 12, 2)->nullable();
            $table->text('requirements_summary')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('ppdb_applicants', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('ppdb_wave_id')->constrained('ppdb_waves')->restrictOnDelete();
            $table->foreignId('education_unit_id')->constrained('education_units')->restrictOnDelete();
            $table->string('registration_number', 40)->unique();
            $table->string('tracking_pin_hash', 255);
            $table->string('full_name', 160)->index();
            $table->string('nickname', 80)->nullable();
            $table->string('nik', 32)->nullable()->index();
            $table->string('nisn', 32)->nullable();
            $table->string('gender', 1);
            $table->string('birth_place', 100);
            $table->date('birth_date');
            $table->unsignedTinyInteger('child_order')->nullable();
            $table->unsignedTinyInteger('siblings_count')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 160)->nullable();
            $table->text('address_line');
            $table->string('rt_rw', 20)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100);
            $table->string('province', 100);
            $table->string('postal_code', 15)->nullable();
            $table->string('previous_school_name', 160)->nullable();
            $table->unsignedSmallInteger('previous_school_year')->nullable();
            $table->string('guardian_name', 160);
            $table->string('guardian_relationship', 30)->default('ayah');
            $table->string('guardian_nik', 32)->nullable()->index();
            $table->string('guardian_phone', 30)->index();
            $table->string('guardian_email', 160)->nullable();
            $table->string('guardian_occupation', 100)->nullable();
            $table->text('guardian_address_line')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('review_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('converted_student_id')->nullable()->unique()->constrained('students')->nullOnDelete();
            $table->foreignId('converted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['ppdb_wave_id', 'education_unit_id', 'status'], 'ppdb_app_wave_unit_status_idx');
        });

        Schema::create('ppdb_applicant_documents', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('ppdb_applicant_id')->constrained('ppdb_applicants')->cascadeOnDelete();
            $table->string('category', 40);
            $table->string('title', 140);
            $table->string('file_path', 255);
            $table->string('original_filename', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size_bytes');
            $table->string('verification_status', 20)->default('pending');
            $table->text('verification_notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['ppdb_applicant_id', 'category'], 'ppdb_doc_app_category_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ppdb_applicant_documents');
        Schema::dropIfExists('ppdb_applicants');
        Schema::dropIfExists('ppdb_waves');
    }
};
