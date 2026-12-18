<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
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

    public function test_associate_portal_shows_direct_commission_and_no_mlm_tree(): void
    {
        $this->seed(DatabaseSeeder::class);

        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();

        $overview = $this->actingAs($assocUser)->get('/associate/dashboard?tab=overview');
        $overview->assertOk();
        $overview->assertSee('Verified Plot Sales');
        $overview->assertSee('My Commission Rate');
        $overview->assertDontSee('Total Group Business');
        $overview->assertDontSee('Genealogy');
    }

    public function test_referral_link_tracks_clicks_landing_inquiries_and_referred_customers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();

        $corridor = PlotCorridor::query()->where('is_active', true)->firstOrFail();

        // Guest visits landing page via Associate referral link -> increments click once per session
        $this->get('/?ref=RE-1001')->assertOk();
        $this->get('/?ref=RE-1001')->assertOk();
        $this->assertSame(1, (int) $rootAssoc->fresh()->referral_clicks);

        // Guest submits callback inquiry -> attributed to RE-1001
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
            'referral_code' => 'RE-1001',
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
        $overview->assertDontSee('Link Clicks:');
    }
}
