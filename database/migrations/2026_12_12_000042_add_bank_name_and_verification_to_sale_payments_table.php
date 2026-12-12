<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('sale_payments', 'bank_name')) {
                $table->string('bank_name', 120)->nullable()->after('payment_mode');
            }
            if (! Schema::hasColumn('sale_payments', 'verification_status')) {
                $table->string('verification_status', 20)->default('VERIFIED')->after('verified_by');
            }
            if (! Schema::hasColumn('sale_payments', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verification_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_payments', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('sale_payments', 'bank_name') ? 'bank_name' : null,
                Schema::hasColumn('sale_payments', 'verification_status') ? 'verification_status' : null,
                Schema::hasColumn('sale_payments', 'verified_at') ? 'verified_at' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
