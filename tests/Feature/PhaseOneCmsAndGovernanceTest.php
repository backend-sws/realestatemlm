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
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseOneCmsAndGovernanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_dynamically_add_plot_corridor_and_form_option_reflected_on_landing_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/landing-cms/corridors', [
            'name' => 'West Tech Corridor',
            'tag' => 'Smart Zone',
            'size_range_label' => '1,500 – 2,500 sq.ft',
            'description' => 'Wide paved avenues near IT park.',
        ])->assertRedirect(route('admin.landing-cms.index'));

        $this->actingAs($superAdmin)->post('/admin/landing-cms/options', [
            'group_key' => 'plot_dimension',
            'label' => '3,000+ sq.ft Estate Plot',
            'value' => '3000+',
        ])->assertRedirect(route('admin.landing-cms.index'));

        $landing = $this->get('/');
        $landing->assertStatus(200);
        $landing->assertSee('West Tech Corridor');
        $landing->assertSee('3,000+ sq.ft Estate Plot');

        $this->post('/inquiry', [
            'full_name' => 'Karan Malhotra',
            'mobile' => '9876543299',
            'preferred_area' => 'West Tech Corridor',
            'plot_dimension' => '3000+',
            'inquiry_type' => 'site_visit',
            'privacy_accepted' => '1',
        ])->assertSessionHas('toast.type', 'success');

        $this->post('/inquiry', [
            'full_name' => 'Invalid Area',
            'mobile' => '9876543288',
            'preferred_area' => 'NonExistent Zone',
            'inquiry_type' => 'site_visit',
            'privacy_accepted' => '1',
        ])->assertSessionHasErrors('preferred_area');
    }

    public function test_admin_can_onboard_direct_associate_and_update_commission_rate(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/associates', [
            'name' => 'Direct Associate',
            'mobile' => '9811111111',
            'email' => 'direct@example.com',
            'pan_number' => 'ABCDE1234F',
            'commission_rate' => 6.50,
            'password' => 'Secret1234',
        ])->assertRedirect(route('admin.associates.index'));

        $created = User::query()->where('email', 'direct@example.com')->firstOrFail()->associate;
        $this->assertNull($created->sponsor_id);
        $this->assertSame(6.5, (float) $created->commission_rate);

        $this->actingAs($superAdmin)->put("/admin/associates/{$created->id}", [
            'name' => 'Direct Associate',
            'mobile' => '9811111111',
            'email' => 'direct@example.com',
            'status' => 'ACTIVE',
            'commission_rate' => 8.00,
            'reason' => 'Annual commission rate increment',
        ])->assertRedirect(route('admin.associates.index'));

        $this->assertSame(8.0, (float) $created->fresh()->commission_rate);
    }

    public function test_a16_kyc_pan_and_bank_are_masked_and_access_is_audited(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $this->actingAs($superAdmin)->put("/admin/associates/{$associate->id}/kyc", [
            'kyc_status' => KycStatus::Verified->value,
            'pan_number' => 'PQRSX7890K',
            'aadhar_number' => '123456789012',
            'pan_document' => UploadedFile::fake()->image('pan.jpg'),
            'aadhar_document' => UploadedFile::fake()->image('aadhar.jpg'),
            'bank_account_number' => '123456789012',
            'ifsc_code' => 'SBIN0001234',
            'bank_name' => 'State Bank of India',
            'status' => 'ACTIVE',
            'reason' => 'Verified physical KYC and cheque',
        ])->assertRedirect(route('admin.associates.show', $associate));

        $profile = $this->actingAs($superAdmin)->get("/admin/associates/{$associate->id}");
        $profile->assertStatus(200);
        $profile->assertSee('PQRSX7890K');
        $profile->assertSee('123456789012');

        $auditor = User::query()->where('email', 'auditor@realestatemlm.test')->firstOrFail();
        $restrictedProfile = $this->actingAs($auditor)->get("/admin/associates/{$associate->id}");
        $restrictedProfile->assertStatus(200);
        $restrictedProfile->assertSee('RESTRICTED');
        $restrictedProfile->assertDontSee('PQRSX7890K');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ASSOCIATE_KYC_VIEWED',
            'entity_id' => (string) $associate->id,
        ]);

        $associateUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $this->actingAs($associateUser)->get("/admin/associates/{$associate->id}")->assertStatus(403);
    }

    public function test_a17_owner_can_update_default_commission_rate_and_live_payout_switch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->from('/admin/settings')->put('/admin/settings/policy', [
            'company_name' => 'Test Realty',
            'default_commission_rate' => 7.50,
            'max_commission_cap' => 25,
            'payout_cycle' => 'MONTHLY',
            'min_payout_threshold' => 500,
            'live_payout_enabled' => '1',
            'reason' => 'Configure direct commission defaults and live payout gate',
        ])->assertRedirect(route('admin.settings.index'));

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $this->assertSame(7.5, (float) $settings->default_commission_rate);
        $this->assertSame(25.0, (float) $settings->max_commission_cap);
        $this->assertTrue((bool) $settings->live_payout_enabled);
    }

    public function test_super_admin_can_configure_id_prefixes_and_sequential_generation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->get('/admin/settings?tab=ids')
            ->assertOk()
            ->assertSee('ID & Code Series Configuration')
            ->assertSee('Associate ID')
            ->assertSee('Booking Number');

        $this->actingAs($superAdmin)->put('/admin/settings/id-formats', [
            'formats' => [
                'associate' => ['prefix' => 'RSC-', 'mode' => 'sequential', 'next_number' => 5001, 'padding' => 4],
                'referral' => ['prefix' => 'REF-', 'mode' => 'sequential', 'next_number' => 101, 'padding' => 4],
                'project' => ['prefix' => 'PRJ-', 'mode' => 'sequential', 'next_number' => 201, 'padding' => 3],
                'booking' => ['prefix' => 'BK-', 'mode' => 'sequential', 'next_number' => 3001, 'padding' => 4],
                'receipt' => ['prefix' => 'RCPT-', 'mode' => 'sequential', 'next_number' => 4001, 'padding' => 4],
                'payout' => ['prefix' => 'PB-', 'mode' => 'sequential', 'next_number' => 6001, 'padding' => 4],
            ],
            'reason' => 'Configure custom RSC sequential prefixes',
        ])->assertRedirect(route('admin.settings.index', ['tab' => 'ids']));

        $this->post('/logout');

        $this->post('/register', [
            'name' => 'First Sequential Member',
            'email' => 'seq1@realestatemlm.test',
            'mobile' => '9811112233',
            'password' => 'Secret@1234',
            'password_confirmation' => 'Secret@1234',
            'agreement_accepted' => '1',
        ])->assertRedirect(route('associate.dashboard'));

        $this->post('/logout');

        $this->post('/register', [
            'name' => 'Second Sequential Member',
            'email' => 'seq2@realestatemlm.test',
            'mobile' => '9811112244',
            'password' => 'Secret@1234',
            'password_confirmation' => 'Secret@1234',
            'agreement_accepted' => '1',
        ])->assertRedirect(route('associate.dashboard'));

        $first = User::query()->where('email', 'seq1@realestatemlm.test')->firstOrFail()->associate;
        $second = User::query()->where('email', 'seq2@realestatemlm.test')->firstOrFail()->associate;

        $this->assertSame('RSC-5001', $first->associate_code);
        $this->assertSame('REF-0101', $first->referral_code);
        $this->assertSame('RSC-5002', $second->associate_code);
        $this->assertSame('REF-0102', $second->referral_code);
    }

    public function test_super_admin_can_customize_sidebar_color_palette(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->get('/admin/settings?tab=theme')
            ->assertOk()
            ->assertSee('Panel Sidebar Color Palette')
            ->assertSee('Ocean Slate Blue')
            ->assertSee('Emerald Forest');

        $this->actingAs($superAdmin)->put('/admin/settings/theme', [
            'preset' => 'emerald_forest',
            'bg_start' => '#065f46',
            'bg_end' => '#064e3b',
            'accent' => '#EC7308',
            'text_mode' => 'dark',
        ])->assertRedirect(route('admin.settings.index', ['tab' => 'theme']));

        $this->actingAs($superAdmin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('--sb-bg-start: #065f46', false);
    }
}
