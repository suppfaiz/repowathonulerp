<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('transfer_submissions', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('student_invoice_id')->constrained('student_invoices')->restrictOnDelete();
            $table->foreignId('submitted_by')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('transfer_date');
            $table->string('sender_name', 120);
            $table->string('sender_reference', 100)->nullable();
            $table->json('destination');
            $table->string('proof_path');
            $table->string('status', 16)->default('pending')->index();
            // NULL releases the slot after review, retaining the submission history.
            $table->boolean('pending_slot')->nullable()->default(true);
            $table->unique(['student_invoice_id', 'pending_slot']);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->foreignId('payment_transaction_id')->nullable()->unique()->constrained('payment_transactions')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->string('bank_reference_key', 100)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_submissions');
        Schema::table('payment_transactions', function (Blueprint $table): void {
            $table->dropUnique(['bank_reference_key']);
            $table->dropColumn('bank_reference_key');
        });
    }
};
