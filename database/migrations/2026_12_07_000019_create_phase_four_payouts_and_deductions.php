<?php

declare(strict_types=1);

use App\Enums\PayoutStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deduction_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->string('rule_type', 24)->default('TDS');
            $table->decimal('rate_percent', 5, 2)->default(0.00);
            $table->decimal('min_threshold_amount', 15, 2)->default(0.00);
            $table->boolean('requires_pan')->default(true);
            $table->decimal('higher_rate_without_pan', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(false)->index();
            $table->string('notes')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('associate_loans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('associate_id')->constrained('associates')->cascadeOnDelete();
            $table->string('loan_code', 40)->unique();
            $table->decimal('principal_amount', 15, 2);
            $table->decimal('balance_amount', 15, 2);
            $table->decimal('installment_amount', 15, 2);
            $table->string('consent_reference', 120);
            $table->string('status', 24)->default('ACTIVE')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('payout_batches', function (Blueprint $table): void {
            $table->id();
            $table->string('batch_code', 40)->unique();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('total_gross_amount', 15, 2)->default(0.00);
            $table->decimal('total_deductions', 15, 2)->default(0.00);
            $table->decimal('total_payable', 15, 2)->default(0.00);
            $table->string('status', 24)->default(PayoutStatus::Draft->value)->index();
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('authorized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payout_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payout_batch_id')->constrained('payout_batches')->cascadeOnDelete();
            $table->foreignId('associate_id')->constrained('associates')->cascadeOnDelete();
            $table->decimal('direct_income', 15, 2)->default(0.00);
            $table->decimal('team_income', 15, 2)->default(0.00);
            $table->decimal('back_forward', 15, 2)->default(0.00);
            $table->decimal('total_income', 15, 2)->default(0.00);
            $table->decimal('tds_amount', 15, 2)->default(0.00);
            $table->decimal('processing_charge', 15, 2)->default(0.00);
            $table->decimal('loan_deduction', 15, 2)->default(0.00);
            $table->decimal('payable_amount', 15, 2)->default(0.00);
            $table->decimal('carry_forward', 15, 2)->default(0.00);
            $table->foreignId('rolled_into_batch_id')->nullable()->constrained('payout_batches')->nullOnDelete();
            $table->string('payment_mode', 32)->nullable();
            $table->string('bank_reference', 120)->nullable();
            $table->string('paid_status', 24)->default('PENDING')->index();
            $table->timestamp('paid_at')->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['payout_batch_id', 'associate_id'], 'pl_batch_associate_unique');
        });

        Schema::table('commission_ledgers', function (Blueprint $table): void {
            $table->foreignId('payout_batch_id')->nullable()->after('policy_version')->constrained('payout_batches')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('commission_ledgers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payout_batch_id');
        });

        Schema::dropIfExists('payout_lines');
        Schema::dropIfExists('payout_batches');
        Schema::dropIfExists('associate_loans');
        Schema::dropIfExists('deduction_rules');
    }
};
