<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('associates', 'deleted_at')) {
            Schema::table('associates', function (Blueprint $table): void {
                $table->softDeletes()->after('updated_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('associates', 'deleted_at')) {
            Schema::table('associates', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }
    }
};
