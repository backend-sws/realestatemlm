<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\CompanySettingsSeeder;
use Database\Seeders\RankSlabSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SetupOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_with_draft_rank_slabs_and_compliance_notice(): void
    {
        $this->seed([
            CompanySettingsSeeder::class,
            RankSlabSeeder::class,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Your Compass in Verified Plotted Real Estate');
        $response->assertSee('Prime Plot Areas');
        $response->assertSee('Project &amp; Site Gallery', false);
        $response->assertSee('Trusted by Plot Buyers');
        $response->assertSee('Frequently Asked Questions');
        $response->assertSee('Privacy Policy');
        $response->assertSee('DRAFT — Pending Owner Approval');
        $response->assertSee('18%');
        $response->assertDontSee('19%');
        $response->assertDontSee('20%');
    }

    public function test_policy_pages_and_callback_inquiry_work(): void
    {
        $this->get('/privacy-policy')->assertStatus(200)->assertSee('Privacy Policy');
        $this->get('/terms-of-service')->assertStatus(200)->assertSee('Terms of Service');
        $this->get('/refund-policy')->assertStatus(200)->assertSee('Refund &amp; Cancellation Policy', false);
        $this->get('/rera-compliance')->assertStatus(200)->assertSee('RERA &amp; Direct-Selling Compliance Disclosure', false);

        $inquiry = $this->post('/inquiry', [
            'full_name' => 'Priya Singh',
            'mobile' => '+91 9876543219',
            'preferred_area' => 'East Bypass Corridor',
            'inquiry_type' => 'site_visit',
            'privacy_accepted' => '1',
        ]);

        $inquiry->assertRedirect(route('landing').'#callback-inquiry');
        $inquiry->assertSessionHas('toast.type', 'success');
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'LANDING_INQUIRY_SUBMITTED',
            'entity_id' => '9876543219',
        ]);
    }
}
