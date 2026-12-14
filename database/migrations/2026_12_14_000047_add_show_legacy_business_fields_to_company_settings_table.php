<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('company_settings', 'show_legacy_business_fields')) {
            Schema::table('company_settings', function (Blueprint $table): void {
                $table->boolean('show_legacy_business_fields')->default(true)->after('live_payout_enabled');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('company_settings', 'show_legacy_business_fields')) {
            Schema::table('company_settings', function (Blueprint $table): void {
                $table->dropColumn('show_legacy_business_fields');
            });
        }
    }
};
