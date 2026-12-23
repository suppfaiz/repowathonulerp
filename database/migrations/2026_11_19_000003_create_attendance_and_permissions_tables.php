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
        Schema::create('student_attendances', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('attendance_date')->index();
            $table->string('session_type', 30)->default('harian');
            $table->string('scope_key', 60)->default('pondok');
            $table->string('status', 20);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'attendance_date', 'session_type', 'scope_key'], 'sa_student_date_session_unique');
        });

        Schema::create('student_permissions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->string('permission_number', 40)->unique();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('permission_type', 30);
            $table->text('reason');
            $table->string('destination', 180);
            $table->string('pickup_person_name', 140)->nullable();
            $table->string('pickup_person_phone', 30)->nullable();
            $table->timestamp('departure_at');
            $table->timestamp('expected_return_at');
            $table->timestamp('actual_returned_at')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->boolean('is_late')->default(false)->index();
            $table->text('approval_notes')->nullable();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('return_recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_permissions');
        Schema::dropIfExists('student_attendances');
    }
};
