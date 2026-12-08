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
            if (! Schema::hasColumn('users', 'father_husband_name')) {
                $table->string('father_husband_name', 150)->nullable()->after('name');
            }
            if (! Schema::hasColumn('users', 'gender')) {
                $table->string('gender', 20)->nullable()->after('father_husband_name');
            }
            if (! Schema::hasColumn('users', 'country')) {
                $table->string('country', 80)->nullable()->default('India')->after('address');
            }
            if (! Schema::hasColumn('users', 'state')) {
                $table->string('state', 100)->nullable()->after('country');
            }
            if (! Schema::hasColumn('users', 'landmark')) {
                $table->string('landmark', 150)->nullable()->after('city');
            }
            if (! Schema::hasColumn('users', 'pincode')) {
                $table->string('pincode', 20)->nullable()->after('landmark');
            }
            if (! Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('pincode');
            }
            if (! Schema::hasColumn('users', 'pan_number')) {
                $table->string('pan_number', 20)->nullable()->after('date_of_birth');
            }
            if (! Schema::hasColumn('users', 'nominee_name')) {
                $table->string('nominee_name', 150)->nullable()->after('pan_number');
            }
            if (! Schema::hasColumn('users', 'nominee_relation')) {
                $table->string('nominee_relation', 80)->nullable()->after('nominee_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            foreach ([
                'father_husband_name',
                'gender',
                'country',
                'state',
                'landmark',
                'pincode',
                'date_of_birth',
                'pan_number',
                'nominee_name',
                'nominee_relation',
            ] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
