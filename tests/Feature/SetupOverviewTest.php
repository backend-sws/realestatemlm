<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Models\Plot;
use App\Models\Project;
use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\LandingCmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetupOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_multipage_website_renders_plots_and_hides_mlm_plan(): void
    {
        $this->seed([
            CompanySettingsSeeder::class,
            LandingCmsSeeder::class,
        ]);

        // 1. Home Page (/)
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Own a Clear-Title Plot in Growing Deoghar');
        $home->assertSee('Deoghar Branch');
        $home->assertSee('Rejuvenating Life');
        $home->assertSee('Latest');
        $home->assertSee('Site Gallery');
        $home->assertSee('hero-deoghar-township.jpg');
        $home->assertSee('deoghar-plots-avenue.jpg');
        $home->assertSee('Prime');
        $home->assertSee('Privacy Policy');

        // Ensure MLM compensation plans, rank slabs, differential math, rewards, and RERA stay hidden publicly
        $home->assertDontSee('Differential Payout');
        $home->assertDontSee('Rank Slabs');
        $home->assertDontSee('Milestone Rewards');
        $home->assertDontSee('JOINING FEE');
        $home->assertDontSee('18%');
        $home->assertDontSee('RERA');

        // 2-6. Dedicated Public URLs
        $this->get('/about')->assertStatus(200)->assertSee('About')->assertDontSee('RERA');
        $this->get('/projects')->assertStatus(200)->assertSee('Available Plots')->assertDontSee('RERA');
        $this->get('/gallery')->assertStatus(200)->assertSee('Deoghar Site &amp; Township Photo Gallery', false)->assertDontSee('RERA');
        $this->get('/faqs')->assertStatus(200)->assertSee('Plot Buying Guide')->assertDontSee('RERA');
        $this->get('/contact')->assertStatus(200)->assertSee('Book a Site Visit')->assertDontSee('RERA');
        $this->get('/login')->assertStatus(200)->assertDontSee('RERA');
        $this->get('/register')->assertStatus(200)->assertDontSee('RERA');
        $this->get('/customer/register')->assertStatus(200)->assertDontSee('RERA');
    }

    public function test_policy_pages_and_callback_inquiry_work(): void
    {
        $this->seed(LandingCmsSeeder::class);

        $this->get('/privacy-policy')->assertStatus(200)->assertSee('Privacy Policy');
        $this->get('/terms-of-service')->assertStatus(200)->assertSee('Terms of Service');
        $this->get('/refund-policy')->assertStatus(200)->assertSee('Refund &amp; Cancellation Policy', false);
        $this->get('/rera-compliance')->assertStatus(200)->assertSee('RERA &amp; Direct-Selling Compliance Disclosure', false);

        $inquiry = $this->post('/inquiry', [
            'full_name' => 'Priya Singh',
            'mobile' => '+91 9876543219',
            'preferred_area' => 'Deoghar – Jasidih Road Corridor',
            'plot_dimension' => '1000-1400',
            'inquiry_type' => 'site_visit',
            'privacy_accepted' => '1',
        ]);

        $inquiry->assertRedirect(route('landing').'#callback-inquiry');
        $inquiry->assertSessionHas('toast.type', 'success');
        $this->assertDatabaseHas('landing_inquiries', [
            'full_name' => 'Priya Singh',
            'normalized_mobile' => '9876543219',
            'preferred_area' => 'Deoghar – Jasidih Road Corridor',
        ]);

        $contactInquiry = $this->post('/inquiry', [
            'source_page' => 'contact',
            'full_name' => 'Rohan Kumar',
            'mobile' => '9876543218',
            'preferred_area' => 'Deoghar – Jasidih Road Corridor',
            'plot_dimension' => '1400-2000',
            'inquiry_type' => 'plot_pricing',
            'privacy_accepted' => '1',
        ]);

        $contactInquiry->assertRedirect(route('public.contact').'#callback-inquiry');
        $contactInquiry->assertSessionHas('toast.type', 'success');
    }

    public function test_public_plot_search_filters_by_corridor_size_and_facing(): void
    {
        $this->seed([
            CompanySettingsSeeder::class,
            LandingCmsSeeder::class,
        ]);

        $project = Project::query()->create([
            'project_code' => 'PRJ-SRCH',
            'name' => 'Bypass Green Enclave',
            'location' => 'East Bypass Road',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'E-1200',
            'area' => 1200,
            'unit' => 'sq.ft',
            'facing' => 'East',
            'base_price' => 1800000,
            'status' => PlotStatus::Available,
        ]);

        Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'N-2500',
            'area' => 2500,
            'unit' => 'sq.ft',
            'facing' => 'North',
            'base_price' => 3500000,
            'status' => PlotStatus::Available,
        ]);

        $this->get('/projects?search=East+Bypass+Corridor&size=1000-1400&facing=East')
            ->assertOk()
            ->assertSee('E-1200')
            ->assertDontSee('N-2500');
    }
}
