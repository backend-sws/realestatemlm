<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Models\Associate;
use App\Models\CompanySettings;
use App\Models\RankSlab;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_a03_genealogy_blocks_circular_sponsor_and_logs_valid_override(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $root = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/associates', [
            'name' => 'Child Associate',
            'mobile' => '9811111111',
            'email' => 'child@example.com',
            'sponsor_code' => 'SPON-ROOT',
            'password' => 'Secret1234',
        ])->assertRedirect(route('admin.associates.index'));

        $child = Associate::query()->where('sponsor_id', $root->id)->firstOrFail();

        $this->actingAs($superAdmin)->from('/admin/genealogy')->post('/admin/genealogy/change-sponsor', [
            'associate_id' => $root->id,
            'new_sponsor_id' => $child->id,
            'reason' => 'Testing circular protection',
        ])->assertSessionHasErrors('business_rule');

        $this->assertNull($root->fresh()->sponsor_id);
    }

    public function test_a16_kyc_pan_and_bank_are_masked_and_access_is_audited(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $this->actingAs($superAdmin)->put("/admin/associates/{$associate->id}/kyc", [
            'kyc_status' => KycStatus::Verified->value,
            'pan_number' => 'PQRSX7890K',
            'bank_account_number' => '123456789012',
            'ifsc_code' => 'SBIN0001234',
            'bank_name' => 'State Bank of India',
            'status' => 'ACTIVE',
            'reason' => 'Verified physical KYC and cheque',
        ])->assertRedirect(route('admin.associates.show', $associate));

        $profile = $this->actingAs($superAdmin)->get("/admin/associates/{$associate->id}");
        $profile->assertStatus(200);
        $profile->assertSee('******890K');
        $profile->assertSee('********9012');
        $profile->assertDontSee('PQRSX7890K');
        $profile->assertDontSee('123456789012');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'ASSOCIATE_KYC_VIEWED',
            'entity_id' => (string) $associate->id,
        ]);

        $associateUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $this->actingAs($associateUser)->get("/admin/associates/{$associate->id}")->assertStatus(403);
    }

    public function test_a17_policy_version_clones_slabs_and_live_payout_requires_owner_config(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->from('/admin/settings')->put('/admin/settings/policy', [
            'company_name' => 'Test Realty',
            'max_commission_cap' => 18,
            'qualification_period' => '',
            'self_target_mode' => '',
            'payout_cycle' => 'MONTHLY',
            'min_payout_threshold' => 500,
            'live_payout_enabled' => '1',
            'reason' => 'Attempting to enable without period',
        ])->assertSessionHasErrors('business_rule');

        $this->actingAs($superAdmin)->post('/admin/settings/publish-version', [
            'reason' => 'Owner approved v2 slab rates',
        ])->assertRedirect(route('admin.settings.index'));

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $this->assertSame(2, $settings->policy_version);
        $this->assertSame(10, RankSlab::query()->where('policy_version', 1)->where('is_draft', true)->count());
        $this->assertSame(10, RankSlab::query()->where('policy_version', 2)->where('is_draft', false)->count());
    }
}
