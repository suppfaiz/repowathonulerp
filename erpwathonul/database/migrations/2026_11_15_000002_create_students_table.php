<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('education_unit_id')->constrained('education_units')->restrictOnDelete();
            $table->string('nis', 40)->unique();
            $table->string('nisn', 20)->nullable()->unique();
            $table->string('nik', 30)->nullable()->index();
            $table->string('full_name', 150)->index();
            $table->string('nickname', 60)->nullable();
            $table->char('gender', 1)->index();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date');
            $table->unsignedTinyInteger('child_order')->nullable();
            $table->unsignedTinyInteger('siblings_count')->nullable();
            $table->string('blood_type', 5)->nullable();
            $table->text('health_notes')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('address_line', 255)->nullable();
            $table->string('rt_rw', 20)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('province', 100)->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('previous_school_name', 150)->nullable();
            $table->unsignedSmallInteger('previous_school_year')->nullable();
            $table->string('previous_certificate_number', 80)->nullable();
            $table->unsignedSmallInteger('entry_year')->index();
            $table->date('entry_date')->nullable();
            $table->string('status', 20)->default('aktif')->index();
            $table->timestamp('status_changed_at')->nullable();
            $table->string('current_class_label', 80)->nullable();
            $table->string('current_dormitory_label', 80)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'entry_year']);
            $table->index(['education_unit_id', 'status']);
            $table->index(['gender', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
