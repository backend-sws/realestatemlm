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
            if (! Schema::hasColumn('associates', 'rank_slab_id')) {
                $table->foreignId('rank_slab_id')->nullable()->after('sponsor_id')->constrained('rank_slabs')->nullOnDelete();
            }
            if (! Schema::hasColumn('associates', 'father_husband_name')) {
                $table->string('father_husband_name', 150)->nullable()->after('rank_slab_id');
            }
            if (! Schema::hasColumn('associates', 'gender')) {
                $table->string('gender', 20)->nullable()->after('father_husband_name');
            }
            if (! Schema::hasColumn('associates', 'address')) {
                $table->text('address')->nullable()->after('gender');
            }
            if (! Schema::hasColumn('associates', 'country')) {
                $table->string('country', 80)->nullable()->default('India')->after('address');
            }
            if (! Schema::hasColumn('associates', 'state')) {
                $table->string('state', 100)->nullable()->after('country');
            }
            if (! Schema::hasColumn('associates', 'city')) {
                $table->string('city', 100)->nullable()->after('state');
            }
            if (! Schema::hasColumn('associates', 'landmark')) {
                $table->string('landmark', 150)->nullable()->after('city');
            }
            if (! Schema::hasColumn('associates', 'pincode')) {
                $table->string('pincode', 20)->nullable()->after('landmark');
            }
            if (! Schema::hasColumn('associates', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('pincode');
            }
            if (! Schema::hasColumn('associates', 'aadhar_number')) {
                $table->string('aadhar_number', 20)->nullable()->after('date_of_birth');
            }
            if (! Schema::hasColumn('associates', 'aadhar_document_path')) {
                $table->string('aadhar_document_path', 255)->nullable()->after('pan_document_path');
            }
            if (! Schema::hasColumn('associates', 'nominee_name')) {
                $table->string('nominee_name', 150)->nullable()->after('aadhar_number');
            }
            if (! Schema::hasColumn('associates', 'nominee_relation')) {
                $table->string('nominee_relation', 80)->nullable()->after('nominee_name');
            }
            if (! Schema::hasColumn('associates', 'account_holder_name')) {
                $table->string('account_holder_name', 150)->nullable()->after('bank_account_encrypted');
            }
            if (! Schema::hasColumn('associates', 'branch_name')) {
                $table->string('branch_name', 120)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('associates', 'account_type')) {
                $table->string('account_type', 30)->nullable()->after('branch_name');
            }
            if (! Schema::hasColumn('associates', 'kyc_rejection_reason')) {
                $table->string('kyc_rejection_reason', 255)->nullable()->after('kyc_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('associates', function (Blueprint $table): void {
            if (Schema::hasColumn('associates', 'rank_slab_id')) {
                $table->dropConstrainedForeignId('rank_slab_id');
            }
            foreach ([
                'father_husband_name',
                'gender',
                'address',
                'country',
                'state',
                'city',
                'landmark',
                'pincode',
                'date_of_birth',
                'aadhar_number',
                'aadhar_document_path',
                'nominee_name',
                'nominee_relation',
                'account_holder_name',
                'branch_name',
                'account_type',
                'kyc_rejection_reason',
            ] as $column) {
                if (Schema::hasColumn('associates', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
