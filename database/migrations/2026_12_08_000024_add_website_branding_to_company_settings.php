<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->string('brand_tagline', 160)->nullable()->after('company_name');
            $table->string('support_phone', 32)->nullable()->after('brand_tagline');
            $table->string('support_email', 160)->nullable()->after('support_phone');
            $table->string('office_address', 255)->nullable()->after('support_email');
            $table->string('advisory_hours', 120)->nullable()->after('office_address');
            $table->string('logo_path')->nullable()->after('advisory_hours');
            $table->string('favicon_path')->nullable()->after('logo_path');
        });
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'brand_tagline',
                'support_phone',
                'support_email',
                'office_address',
                'advisory_hours',
                'logo_path',
                'favicon_path',
            ]);
        });
    }
};
