<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('associate_advance_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('associate_id')->constrained('associates')->cascadeOnDelete();
            $table->foreignId('associate_loan_id')->nullable()->constrained('associate_loans')->nullOnDelete();
            $table->string('type', 30); // ADVANCE, REPAYMENT, PAYOUT_DEDUCTION
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->string('payment_mode', 40)->nullable();
            $table->string('transaction_ref', 120)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('associate_advance_transactions');
    }
};
