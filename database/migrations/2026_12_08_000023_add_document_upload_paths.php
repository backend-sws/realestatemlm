<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('associates', function (Blueprint $table): void {
            $table->string('pan_document_path')->nullable()->after('pan_encrypted');
            $table->string('bank_proof_path')->nullable()->after('bank_account_encrypted');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('registry_document_path')->nullable()->after('registry_status');
        });

        Schema::table('sale_payments', function (Blueprint $table): void {
            $table->string('payment_slip_path')->nullable()->after('receipt_number');
        });
    }

    public function down(): void
    {
        Schema::table('sale_payments', function (Blueprint $table): void {
            $table->dropColumn('payment_slip_path');
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn('registry_document_path');
        });

        Schema::table('associates', function (Blueprint $table): void {
            $table->dropColumn(['pan_document_path', 'bank_proof_path']);
        });
    }
};
