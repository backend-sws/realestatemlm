<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\PlotCorridor;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssociateReferralAndTreeTest extends TestCase
{
    use RefreshDatabase;

    public function test_associate_team_tree_renders_multilevel_hierarchy_and_share_links(): void
    {
        $this->seed(DatabaseSeeder::class);

        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();

        $l1User = User::query()->create([
            'name' => 'Level One Partner',
            'email' => 'l1partner@test.com',
            'mobile' => '9810000001',
            'role' => UserRole::Associate,
            'status' => 'ACTIVE',
            'password' => bcrypt('Password@123'),
        ]);

        $l1Assoc = Associate::query()->create([
            'user_id' => $l1User->id,
            'associate_code' => 'RE-L101',
            'referral_code' => 'SPON-L101',
            'sponsor_id' => $rootAssoc->id,
            'kyc_status' => KycStatus::Verified,
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);

        $l2User = User::query()->create([
            'name' => 'Level Two Partner',
            'email' => 'l2partner@test.com',
            'mobile' => '9810000002',
            'role' => UserRole::Associate,
            'status' => 'ACTIVE',
            'password' => bcrypt('Password@123'),
        ]);

        Associate::query()->create([
            'user_id' => $l2User->id,
            'associate_code' => 'RE-L202',
            'referral_code' => 'SPON-L202',
            'sponsor_id' => $l1Assoc->id,
            'kyc_status' => KycStatus::Pending,
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);

        $overview = $this->actingAs($assocUser)->get('/associate/dashboard?tab=overview');
        $overview->assertOk();
        $overview->assertSee('Associate Share Links &amp; Live Tracking', false);
        $overview->assertSee('https://wa.me/?text=', false);
        $overview->assertSee('https://t.me/share/url', false);
        $overview->assertSee(route('register', ['ref' => $rootAssoc->associate_code]), false);
        $overview->assertSee(route('landing', ['ref' => $rootAssoc->associate_code]), false);

        $treeView = $this->actingAs($assocUser)->get('/associate/dashboard?tab=network');
        $treeView->assertOk();
        $treeView->assertSee('Visual Team Hierarchy Tree (Canvas)');
        $treeView->assertSee('data-genealogy-canvas', false);
        $treeView->assertSee('My Interactive Sponsor Genealogy List');
        $treeView->assertSee('RE-1001');
        $treeView->assertSee('RE-L101');
        $treeView->assertSee('Level One Partner');
        $treeView->assertSee('RE-L202');
        $treeView->assertSee('Level Two Partner');
        $treeView->assertDontSee('l1partner@test.com');
        $treeView->assertDontSee('9810000002');

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $this->actingAs($superAdmin)->get('/admin/genealogy')
            ->assertOk()
            ->assertSee('Visual Sponsor Hierarchy Tree')
            ->assertSee('data-genealogy-canvas', false)
            ->assertSee('RE-L202');
    }

    public function test_referral_link_tracks_clicks_landing_inquiries_and_referred_customers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();

        $corridor = PlotCorridor::query()->where('is_active', true)->firstOrFail();

        // Guest visits landing page via Associate referral link -> increments click once per session
        $this->get('/?ref=SPON-ROOT')->assertOk();
        $this->get('/?ref=SPON-ROOT')->assertOk();
        $this->assertSame(1, (int) $rootAssoc->fresh()->referral_clicks);

        // Guest submits callback inquiry -> attributed to SPON-ROOT
        $this->post('/inquiry', [
            'full_name' => 'Referral Visitor',
            'mobile' => '9822233344',
            'preferred_area' => $corridor->name,
            'inquiry_type' => 'site_visit',
            'privacy_accepted' => '1',
        ])->assertSessionHas('toast.type', 'success');

        $this->assertDatabaseHas('landing_inquiries', [
            'normalized_mobile' => '9822233344',
            'referred_by_associate_id' => $rootAssoc->id,
        ]);

        // Guest registers as Customer via same referral session -> attributed to RE-1001
        $this->get('/customer/register')->assertOk()->assertSee($rootAssoc->associate_code);

        $this->post('/customer/register', [
            'name' => 'Referred Buyer Priya',
            'mobile' => '9833344455',
            'email' => 'priya.buyer@example.com',
            'referral_code' => 'SPON-ROOT',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ])->assertRedirect(route('customer.dashboard'));

        $customer = User::query()->where('email', 'priya.buyer@example.com')->firstOrFail();
        $this->assertSame($rootAssoc->id, $customer->referred_by_associate_id);

        // Give referred buyer a plot booking so Associate sees booking count & purchase value
        $project = Project::query()->create([
            'project_code' => 'PRJ-REF',
            'name' => 'Referral Park',
            'location' => 'West Corridor',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);
        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'R-10',
            'area' => 1000,
            'unit' => 'sq.ft',
            'base_price' => 1800000,
            'status' => PlotStatus::Booked,
        ]);
        $lead = Lead::query()->create([
            'name' => $customer->name,
            'mobile' => $customer->mobile,
            'normalized_mobile' => $customer->mobile,
            'email' => $customer->email,
            'normalized_email' => $customer->email,
            'source' => 'ASSOCIATE_REFERRAL',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $salesAdmin->id,
        ]);
        Booking::query()->create([
            'booking_number' => 'BK-REF-10',
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'active_plot_id' => $plot->id,
            'seller_associate_id' => $rootAssoc->id,
            'agreed_price' => 1800000,
            'discount_amount' => 0,
            'token_amount' => 200000,
            'registry_status' => 'PENDING',
            'status' => PlotStatus::Booked,
        ]);

        // Logout customer & log in as Associate to inspect referred customer & tracking stats
        $this->post('/logout');

        $leadsView = $this->actingAs($assocUser)->get('/associate/dashboard?tab=leads');
        $leadsView->assertOk();
        $leadsView->assertSee('Referred Buyer Priya');
        $leadsView->assertSee('1,800,000');
        $leadsView->assertSee('Referral Visitor');

        $overview = $this->actingAs($assocUser)->get('/associate/dashboard?tab=overview');
        $overview->assertOk();
        $overview->assertSee('Link Clicks:');
    }
}
