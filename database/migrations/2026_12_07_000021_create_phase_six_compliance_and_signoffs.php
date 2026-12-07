<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_checklists', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 32)->index();
            $table->string('item_key', 64)->unique();
            $table->unsignedInteger('item_number')->nullable();
            $table->string('title', 160);
            $table->string('default_state', 180);
            $table->string('required_decision', 220);
            $table->string('status', 24)->default('PENDING')->index();
            $table->text('decision_notes')->nullable();
            $table->foreignId('signed_off_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_off_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_checklists');
    }
};
