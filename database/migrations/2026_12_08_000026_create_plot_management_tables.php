<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('projects', 'city')) {
            Schema::table('projects', function (Blueprint $table): void {
                $table->string('city', 120)->nullable()->after('location');
            });
        }

        if (! Schema::hasTable('plc_charges')) {
            Schema::create('plc_charges', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120)->unique();
                $table->decimal('amount', 10, 2)->default(0);
                $table->string('charge_type', 30)->default('PERCENTAGE');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('project_blocks')) {
            Schema::create('project_blocks', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->string('name', 100);
                $table->timestamps();

                $table->unique(['project_id', 'name']);
            });
        }

        Schema::table('plots', function (Blueprint $table): void {
            if (! Schema::hasColumn('plots', 'project_block_id')) {
                $table->foreignId('project_block_id')->nullable()->after('project_id')->constrained('project_blocks')->nullOnDelete();
            }
            if (! Schema::hasColumn('plots', 'property_type')) {
                $table->string('property_type', 80)->nullable()->after('block_sector');
            }
            if (! Schema::hasColumn('plots', 'plc_charge_id')) {
                $table->foreignId('plc_charge_id')->nullable()->after('facing')->constrained('plc_charges')->nullOnDelete();
            }
            if (! Schema::hasColumn('plots', 'suffix')) {
                $table->string('suffix', 40)->nullable()->after('plot_number');
            }
        });

        if (! Schema::hasTable('plot_holds')) {
            Schema::create('plot_holds', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('plot_id')->constrained('plots')->cascadeOnDelete();
                $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
                $table->foreignId('project_block_id')->nullable()->constrained('project_blocks')->nullOnDelete();
                $table->date('request_date');
                $table->string('customer_name', 150);
                $table->string('father_husband_name', 150)->nullable();
                $table->string('gender', 20)->nullable();
                $table->text('address')->nullable();
                $table->string('state', 100)->nullable();
                $table->string('city', 100)->nullable();
                $table->string('pin', 20)->nullable();
                $table->string('mobile', 25);
                $table->string('status', 30)->default('ACTIVE');
                $table->foreignId('held_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('plot_holds');

        Schema::table('plots', function (Blueprint $table): void {
            if (Schema::hasColumn('plots', 'plc_charge_id')) {
                $table->dropConstrainedForeignId('plc_charge_id');
            }
            if (Schema::hasColumn('plots', 'project_block_id')) {
                $table->dropConstrainedForeignId('project_block_id');
            }
            foreach (['property_type', 'suffix'] as $col) {
                if (Schema::hasColumn('plots', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('project_blocks');
        Schema::dropIfExists('plc_charges');

        if (Schema::hasColumn('projects', 'city')) {
            Schema::table('projects', function (Blueprint $table): void {
                $table->dropColumn('city');
            });
        }
    }
};
