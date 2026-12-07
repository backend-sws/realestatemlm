<?php

declare(strict_types=1);

use App\Enums\KycStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('associates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('associate_code', 32)->unique();
            $table->string('referral_code', 32)->unique();
            $table->foreignId('sponsor_id')->nullable()->constrained('associates')->nullOnDelete();
            $table->string('kyc_status', 32)->default(KycStatus::Pending->value)->index();
            $table->text('pan_encrypted')->nullable();
            $table->text('bank_account_encrypted')->nullable();
            $table->string('ifsc_code', 20)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->timestamp('bank_verified_at')->nullable();
            $table->timestamp('contract_accepted_at')->nullable();
            $table->string('status', 32)->default('ACTIVE')->index();
            $table->timestamp('activated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('associates');
    }
};
