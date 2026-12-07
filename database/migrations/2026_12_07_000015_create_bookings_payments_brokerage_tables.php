<?php

declare(strict_types=1);

use App\Enums\PlotStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $table->string('booking_number', 32)->unique();
            $table->foreignId('customer_lead_id')->constrained('leads')->restrictOnDelete();
            $table->foreignId('plot_id')->constrained('plots')->restrictOnDelete();
            $table->unsignedBigInteger('active_plot_id')->nullable()->unique();
            $table->foreignId('seller_associate_id')->constrained('associates')->restrictOnDelete();
            $table->decimal('agreed_price', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->foreignId('discount_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('token_amount', 15, 2)->default(0.00);
            $table->json('payment_terms')->nullable();
            $table->string('registry_status', 32)->default('PENDING')->index();
            $table->timestamp('registry_verified_at')->nullable();
            $table->foreignId('registry_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default(PlotStatus::Booked->value)->index();
            $table->timestamp('sale_verified_at')->nullable();
            $table->foreignId('sale_verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('eligible_at')->nullable()->index();
            $table->timestamp('cancelled_at')->nullable();
            $table->decimal('refund_amount', 15, 2)->default(0.00);
            $table->timestamps();
        });

        Schema::create('sale_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->unsignedInteger('installment_no')->default(1);
            $table->date('due_date')->nullable();
            $table->decimal('due_amount', 15, 2)->default(0.00);
            $table->decimal('paid_amount', 15, 2);
            $table->string('payment_mode', 32);
            $table->string('bank_reference', 100)->nullable();
            $table->string('receipt_number', 48)->unique();
            $table->timestamp('paid_at');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('brokerage_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->string('invoice_number', 48)->unique();
            $table->decimal('gross_brokerage', 15, 2);
            $table->decimal('gst_tax_component', 15, 2)->default(0.00);
            $table->decimal('external_broker_share', 15, 2)->default(0.00);
            $table->decimal('commissionable_brokerage', 15, 2);
            $table->decimal('cleared_amount', 15, 2);
            $table->date('cleared_date')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brokerage_receipts');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('bookings');
    }
};
