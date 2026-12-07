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
            $table->unsignedBigInteger('referral_clicks')->default(0)->after('referral_code');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('referred_by_associate_id')
                ->nullable()
                ->after('status')
                ->constrained('associates')
                ->nullOnDelete();
        });

        Schema::table('landing_inquiries', function (Blueprint $table): void {
            $table->foreignId('referred_by_associate_id')
                ->nullable()
                ->after('assigned_to_user_id')
                ->constrained('associates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('landing_inquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referred_by_associate_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('referred_by_associate_id');
        });

        Schema::table('associates', function (Blueprint $table): void {
            $table->dropColumn('referral_clicks');
        });
    }
};
