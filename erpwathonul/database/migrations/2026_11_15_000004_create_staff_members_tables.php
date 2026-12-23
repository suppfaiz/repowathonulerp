<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('staff_members', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('employee_number', 40)->nullable()->unique();
            $table->string('full_name', 150)->index();
            $table->char('gender', 1)->index();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('nik', 30)->nullable()->index();
            $table->string('phone', 30)->nullable()->index();
            $table->string('email', 190)->nullable()->index();
            $table->text('address')->nullable();
            $table->string('last_education', 100)->nullable();
            $table->string('major_field', 120)->nullable();
            $table->string('personnel_category', 30)->index();
            $table->string('employment_status', 30)->default('tetap')->index();
            $table->date('join_date')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('teachers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_member_id')->unique()->constrained('staff_members')->cascadeOnDelete();
            $table->foreignId('primary_education_unit_id')->nullable()->constrained('education_units')->nullOnDelete();
            $table->string('nuptk', 30)->nullable()->unique();
            $table->string('teaching_specialty', 150)->nullable();
            $table->string('certification_status', 40)->nullable();
            $table->boolean('is_tahfidz_mentor')->default(false);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('staff_member_id')->unique()->constrained('staff_members')->cascadeOnDelete();
            $table->string('department', 100)->nullable()->index();
            $table->string('position_title', 120)->nullable();
            $table->string('work_shift', 40)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
        Schema::dropIfExists('teachers');
        Schema::dropIfExists('staff_members');
    }
};
