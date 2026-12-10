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
            if (! Schema::hasColumn('associates', 'district')) {
                $table->string('district', 100)->nullable()->after('state');
            }
        });
    }

    public function down(): void
    {
        Schema::table('associates', function (Blueprint $table): void {
            if (Schema::hasColumn('associates', 'district')) {
                $table->dropColumn('district');
            }
        });
    }
};
