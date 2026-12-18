<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Models\Associate;
use App\Models\CompanySettings;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseSixSecurityAndComplianceTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_and_kyc_masking_audit_and_clean_activity_logs_work(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $projectManager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        // Sidebar should stay clean without extra compliance clutter for project managers
        $pmDashboard = $this->actingAs($projectManager)->get('/admin/dashboard');
        $pmDashboard->assertStatus(200);
        $pmDashboard->assertDontSee('Launch &amp; Compliance', false);

        $this->actingAs($superAdmin)->put("/admin/associates/{$associate->id}/kyc", [
            'kyc_status' => KycStatus::Verified->value,
            'pan_number' => 'ABCDE1234F',
            'aadhar_number' => '123456789012',
            'pan_document' => UploadedFile::fake()->image('pan.jpg'),
            'aadhar_document' => UploadedFile::fake()->image('aadhar.jpg'),
            'bank_account_number' => '998877665544',
            'ifsc_code' => 'HDFC0001234',
            'bank_name' => 'HDFC Bank',
            'status' => 'ACTIVE',
            'reason' => 'Phase 6 security audit verification',
        ])->assertRedirect(route('admin.associates.show', $associate));

        $freshAssociate = $associate->fresh();
        $serialized = $freshAssociate->toArray();
        $this->assertArrayNotHasKey('pan_encrypted', $serialized);
        $this->assertArrayNotHasKey('bank_account_encrypted', $serialized);

        $viewResponse = $this->actingAs($superAdmin)->get("/admin/associates/{$associate->id}");
        $viewResponse->assertStatus(200);
        $viewResponse->assertSee('ABCDE1234F');
        $viewResponse->assertSee('998877665544');

        $auditor = User::query()->where('email', 'auditor@realestatemlm.test')->firstOrFail();
        $auditorView = $this->actingAs($auditor)->get("/admin/associates/{$associate->id}");
        $auditorView->assertStatus(200);
        $auditorView->assertSee('RESTRICTED');
        $auditorView->assertDontSee('ABCDE1234F');
        $auditorView->assertDontSee('998877665544');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ASSOCIATE_KYC_VIEWED',
            'entity_type' => Associate::class,
            'entity_id' => $associate->id,
        ]);

        // Super Admin can inspect activity history inside Policy & Slabs -> Activity Logs
        $logsPage = $this->actingAs($superAdmin)->get('/admin/settings?tab=logs');
        $logsPage->assertStatus(200);
        $logsPage->assertSee('Recent Admin Activity Logs');
        $logsPage->assertSee('ASSOCIATE_KYC_VIEWED');
    }

    public function test_live_payout_policy_gate_and_backup_verify_cli_work(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->put('/admin/settings/policy', [
            'company_name' => 'RealEstate MLM',
            'max_commission_cap' => 18,
            'qualification_period' => 'lifetime',
            'self_target_mode' => 'rank_upgrade_gate',
            'entry_rank_enabled' => '1',
            'payout_cycle' => 'MONTHLY',
            'min_payout_threshold' => 1000,
            'live_payout_enabled' => '1',
            'reason' => 'Owner approved live payout settings',
        ])->assertRedirect(route('admin.settings.index'));

        $this->assertTrue(CompanySettings::query()->latest('policy_version')->firstOrFail()->live_payout_enabled);

        $this->artisan('ops:backup-verify', ['--keep' => 2])->assertExitCode(0);

        $backupDir = storage_path('app/backups');
        $this->assertTrue(File::isDirectory($backupDir));
        $this->assertNotEmpty(File::files($backupDir));

        foreach (File::files($backupDir) as $file) {
            File::delete($file->getPathname());
        }
    }
}
