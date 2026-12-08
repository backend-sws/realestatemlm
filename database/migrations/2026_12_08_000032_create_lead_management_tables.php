<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lead_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->foreignId('lead_category_id')->nullable()->after('source')->constrained('lead_categories')->nullOnDelete();
            $table->foreignId('lead_source_id')->nullable()->after('lead_category_id')->constrained('lead_sources')->nullOnDelete();
            $table->string('alternate_mobile', 25)->nullable()->after('normalized_mobile');
            $table->decimal('estimated_price', 15, 2)->nullable()->after('budget');
            $table->text('address')->nullable()->after('city');
            $table->string('country', 80)->nullable()->default('India')->after('address');
            $table->string('state', 100)->nullable()->after('country');
            $table->string('pincode', 20)->nullable()->after('state');
            $table->date('lead_date')->nullable()->after('pincode');
            $table->date('follow_up_date')->nullable()->after('lead_date');
            $table->date('next_follow_up_date')->nullable()->after('follow_up_date');
            $table->string('priority', 20)->nullable()->default('Medium')->after('status');
            $table->text('remark')->nullable()->after('resolution_notes');
        });

        Schema::create('lead_follow_ups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->date('follow_up_date');
            $table->date('next_follow_up_date')->nullable();
            $table->string('status', 40)->nullable();
            $table->string('priority', 20)->nullable();
            $table->text('remark')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();
        foreach (['Plot', 'Villa', 'Open Plot', 'Flat'] as $cat) {
            DB::table('lead_categories')->insertOrIgnore([
                'name' => $cat,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        foreach (['Walk-In', 'Website', 'Associate Referral', 'Phone Inquiry', 'Social Media'] as $src) {
            DB::table('lead_sources')->insertOrIgnore([
                'name' => $src,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_follow_ups');
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('lead_category_id');
            $table->dropConstrainedForeignId('lead_source_id');
            $table->dropColumn([
                'alternate_mobile',
                'estimated_price',
                'address',
                'country',
                'state',
                'pincode',
                'lead_date',
                'follow_up_date',
                'next_follow_up_date',
                'priority',
                'remark',
            ]);
        });
        Schema::dropIfExists('lead_sources');
        Schema::dropIfExists('lead_categories');
    }
};
