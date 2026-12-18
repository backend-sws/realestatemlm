<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\BrokerageReceipt;
use App\Models\LandingFormOption;
use App\Models\LandingMediaItem;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\PlotCorridor;
use App\Models\PlotPriceHistory;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCrudAndFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_project_and_plot_edit_with_search_and_filter(): void
    {
        $this->seed(DatabaseSeeder::class);
        $manager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-500',
            'name' => 'Emerald Meadows',
            'location' => 'Bypass Road',
            'promoter_name' => 'Dev Group',
            'rera_status' => 'PENDING_REVIEW',
            'status' => 'ACTIVE',
            'is_featured_on_landing' => true,
        ]);

        $other = Project::query()->create([
            'project_code' => 'PRJ-501',
            'name' => 'Sunset Villas',
            'location' => 'South Zone',
            'rera_status' => 'REGISTERED',
            'status' => 'UPCOMING',
            'is_featured_on_landing' => false,
        ]);

        $this->actingAs($manager)->get('/admin/projects?search=Emerald&status=ACTIVE')
            ->assertOk()
            ->assertSee('Emerald Meadows')
            ->assertDontSee('Sunset Villas');

        $this->actingAs($manager)->put("/admin/projects/{$project->id}", [
            'name' => 'Emerald Meadows Phase 2',
            'location' => 'New Bypass Corridor',
            'promoter_name' => 'Dev Group LLP',
            'rera_number' => 'BRERAP-500',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
            'is_featured_on_landing' => '1',
        ])->assertRedirect(route('admin.projects.index'));

        $this->assertSame('Emerald Meadows Phase 2', $project->fresh()->name);
        $this->assertSame('BRERAP-500', $project->fresh()->rera_number);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'B-201',
            'area' => 1500,
            'unit' => 'sq.ft',
            'facing' => 'North',
            'base_price' => 2500000,
            'status' => PlotStatus::Available,
        ]);

        $this->actingAs($manager)->put("/admin/plots/{$plot->id}", [
            'plot_number' => 'B-201A',
            'area' => 1550,
            'unit' => 'sq.ft',
            'facing' => 'North-East',
            'base_price' => 2750000,
            'reason' => 'Corner road widening revision',
        ])->assertRedirect(route('admin.projects.show', $project));

        $this->assertSame('B-201A', $plot->fresh()->plot_number);
        $this->assertSame(2750000.0, (float) $plot->fresh()->base_price);
        $this->assertTrue(
            PlotPriceHistory::query()->where('plot_id', $plot->id)->where('new_price', 2750000)->exists()
        );

        $this->actingAs($manager)->get("/admin/projects/{$project->id}?search=B-201A&status=AVAILABLE")
            ->assertOk()
            ->assertSee('B-201A');

        $this->assertNotNull($other);
    }

    public function test_lead_search_filter_and_edit(): void
    {
        $this->seed(DatabaseSeeder::class);
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();

        $this->actingAs($salesAdmin)->post('/admin/leads', [
            'name' => 'Aarti Sharma',
            'mobile' => '9876500112',
            'email' => 'aarti@example.com',
            'source' => 'WEBSITE',
            'consent_given' => '1',
        ])->assertRedirect(route('admin.leads.index'));

        $lead = Lead::query()->where('normalized_mobile', '9876500112')->firstOrFail();

        $this->actingAs($salesAdmin)->put("/admin/leads/{$lead->id}", [
            'name' => 'Aarti Verma',
            'mobile' => '9876500112',
            'email' => 'aarti.verma@example.com',
            'city' => 'Patna',
            'budget' => 3000000,
            'source' => 'REFERRAL',
            'status' => 'NEGOTIATION',
        ])->assertRedirect(route('admin.leads.index'));

        $fresh = $lead->fresh();
        $this->assertSame('Aarti Verma', $fresh->name);
        $this->assertSame('NEGOTIATION', $fresh->status);

        $this->actingAs($salesAdmin)->get('/admin/leads?search=Verma&status=NEGOTIATION')
            ->assertOk()
            ->assertSee('Aarti Verma');
    }

    public function test_booking_edit_filter_and_cancel_releases_plot_lock(): void
    {
        $this->seed(DatabaseSeeder::class);
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();
        $assoc = Associate::query()->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-BK1',
            'name' => 'Booking Test Park',
            'location' => 'West Zone',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'C-12',
            'area' => 1200,
            'unit' => 'sq.ft',
            'base_price' => 2000000,
            'status' => PlotStatus::Available,
        ]);

        $lead = Lead::query()->create([
            'name' => 'Rohan Mehta',
            'mobile' => '9898989898',
            'normalized_mobile' => '9898989898',
            'source' => 'WALK_IN',
            'status' => 'NEW',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $salesAdmin->id,
        ]);

        $this->actingAs($salesAdmin)->post('/admin/bookings', [
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $assoc->id,
            'agreed_price' => 2000000,
            'token_amount' => 100000,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR-BK-1',
        ])->assertRedirect(route('admin.bookings.index'));

        $booking = Booking::query()->where('plot_id', $plot->id)->firstOrFail();

        $this->actingAs($salesAdmin)->put("/admin/bookings/{$booking->id}", [
            'agreed_price' => 1950000,
            'discount_amount' => 50000,
            'payment_terms' => '30-60-10 milestone schedule',
            'reason' => 'Approved fest discount',
        ])->assertRedirect(route('admin.bookings.index'));

        $this->assertSame(1950000.0, (float) $booking->fresh()->agreed_price);

        $this->actingAs($salesAdmin)->get('/admin/bookings?search=Rohan')
            ->assertOk()
            ->assertSee($booking->booking_number);

        $this->actingAs($salesAdmin)->post("/admin/bookings/{$booking->id}/cancel", [
            'refund_amount' => 95000,
            'reason' => 'Customer withdrew prior to registry',
        ])->assertRedirect(route('admin.bookings.index'));

        $cancelled = $booking->fresh();
        $this->assertNull($cancelled->active_plot_id);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame(PlotStatus::Refunded, $cancelled->status);
        $this->assertSame(PlotStatus::Available, $plot->fresh()->status);
    }

    public function test_brokerage_receipt_edit_and_associate_edit_and_cms_updates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $assoc = Associate::query()->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-BRK',
            'name' => 'Brokerage Estate',
            'location' => 'East Corridor',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'D-44',
            'area' => 1000,
            'unit' => 'sq.ft',
            'base_price' => 1500000,
            'status' => PlotStatus::Available,
        ]);

        $lead = Lead::query()->create([
            'name' => 'Neha Gupta',
            'mobile' => '9777777777',
            'normalized_mobile' => '9777777777',
            'source' => 'WALK_IN',
            'status' => 'NEW',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $superAdmin->id,
        ]);

        $this->actingAs($superAdmin)->post('/admin/bookings', [
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $assoc->id,
            'agreed_price' => 1500000,
            'token_amount' => 100000,
            'payment_mode' => 'UPI',
        ])->assertRedirect(route('admin.bookings.index'));

        $booking = Booking::query()->where('plot_id', $plot->id)->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/brokerage', [
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-9001',
            'gross_brokerage' => 50000,
            'gst_tax_component' => 5000,
            'external_broker_share' => 0,
            'cleared_date' => now()->toDateString(),
        ])->assertRedirect(route('admin.brokerage.index'));

        $receipt = BrokerageReceipt::query()->where('invoice_number', 'INV-9001')->firstOrFail();

        $this->actingAs($superAdmin)->put("/admin/brokerage/{$receipt->id}", [
            'gross_brokerage' => 60000,
            'gst_tax_component' => 9000,
            'external_broker_share' => 1000,
            'cleared_date' => now()->toDateString(),
            'notes' => 'Reconciled bank credit',
            'reason' => 'Invoice revised by accounts',
        ])->assertRedirect(route('admin.brokerage.index'));

        $this->assertSame(50000.0, (float) $receipt->fresh()->commissionable_brokerage);

        // Associate Edit & Status Filter
        $this->actingAs($superAdmin)->put("/admin/associates/{$assoc->id}", [
            'name' => 'Root Leader Updated',
            'mobile' => $assoc->user->mobile,
            'email' => $assoc->user->email,
            'status' => 'ACTIVE',
            'reason' => 'Display name standardized',
        ])->assertRedirect(route('admin.associates.index'));

        $this->actingAs($superAdmin)->get('/admin/associates?status=ACTIVE')
            ->assertOk()
            ->assertSee('Root Leader Updated');

        // Landing CMS Corridor, Option & Media Edits
        $corridor = PlotCorridor::query()->firstOrFail();
        $this->actingAs($superAdmin)->put("/admin/landing-cms/corridors/{$corridor->id}", [
            'name' => 'Updated Prime Corridor',
            'tag' => 'Priority',
            'size_range_label' => '1200 - 2400 sq.ft',
            'description' => 'Wide paved roads with clear demarcation.',
        ])->assertRedirect(route('admin.landing-cms.index'));
        $this->assertSame('Updated Prime Corridor', $corridor->fresh()->name);

        $option = LandingFormOption::query()->firstOrFail();
        $this->actingAs($superAdmin)->put("/admin/landing-cms/options/{$option->id}", [
            'label' => '1,200 – 1,800 sq.ft (Corner)',
            'sort_order' => 2,
        ])->assertRedirect(route('admin.landing-cms.index'));
        $this->assertSame('1,200 – 1,800 sq.ft (Corner)', $option->fresh()->label);

        $media = LandingMediaItem::query()->firstOrFail();
        $this->actingAs($superAdmin)->put("/admin/landing-cms/media/{$media->id}", [
            'title' => 'Updated Showcase Title',
            'subtitle' => 'RERA Verified Zone',
            'body' => 'Updated gallery description.',
            'rating' => 5,
        ])->assertRedirect(route('admin.landing-cms.index'));
        $this->assertSame('Updated Showcase Title', $media->fresh()->title);
    }

    public function test_sidebar_dropdowns_and_sub_tabs_render_focused_sections(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->get('/admin/leads?tab=leads')
            ->assertOk()
            ->assertSee('CRM Leads (0 total)')
            ->assertDontSee('Scheduled Site Visits (');

        $this->actingAs($superAdmin)->get('/admin/leads?tab=visits')
            ->assertOk()
            ->assertSee('Scheduled Site Visits (0 total)')
            ->assertDontSee('Duplicate Lead Conflict Queue (');

        $this->actingAs($superAdmin)->get('/admin/leads?tab=duplicates')
            ->assertOk()
            ->assertSee('Duplicate Lead Conflict Queue');

        $this->actingAs($superAdmin)->get('/admin/landing-cms?tab=options')
            ->assertOk()
            ->assertSee('Inquiry & Plot Finder Dropdown Options')
            ->assertDontSee('Public Callback & Site-Visit Inquiries');

        $this->actingAs($superAdmin)->get('/admin/landing-cms?tab=inquiries')
            ->assertOk()
            ->assertSee('Public Callback & Site-Visit Inquiries');

        $option = LandingFormOption::query()->firstOrFail();
        $this->actingAs($superAdmin)->put("/admin/landing-cms/options/{$option->id}", [
            'redirect_tab' => 'options',
            'label' => 'Focused Tab Label',
            'sort_order' => 1,
        ])->assertRedirect(route('admin.landing-cms.index', ['tab' => 'options']));

        $this->actingAs($superAdmin)->get('/admin/settings?tab=ids')
            ->assertOk()
            ->assertSee('ID &amp; Code Series Configuration', false)
            ->assertDontSee('Owner Policy Configuration');
    }
}
