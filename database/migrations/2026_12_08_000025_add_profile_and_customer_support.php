<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('profile_photo_path')->nullable()->after('mobile');
            $table->string('city', 100)->nullable()->after('profile_photo_path');
            $table->string('address', 255)->nullable()->after('city');
        });

        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->unsignedBigInteger('associate_id')->nullable()->change();
            $table->foreignId('user_id')->nullable()->after('associate_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['profile_photo_path', 'city', 'address']);
        });
    }
};
