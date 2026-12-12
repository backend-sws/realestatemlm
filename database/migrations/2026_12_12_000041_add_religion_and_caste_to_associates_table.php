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
            if (! Schema::hasColumn('associates', 'religion')) {
                $table->string('religion', 60)->nullable()->after('gender');
            }
            if (! Schema::hasColumn('associates', 'caste')) {
                $table->string('caste', 60)->nullable()->after('religion');
            }
        });
    }

    public function down(): void
    {
        Schema::table('associates', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('associates', 'religion') ? 'religion' : null,
                Schema::hasColumn('associates', 'caste') ? 'caste' : null,
            ]));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
