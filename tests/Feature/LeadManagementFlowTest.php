<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\LeadCategory;
use App\Models\LeadSource;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadManagementFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lead_categories_sources_add_lead_report_and_followups(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        // 1. Add & Update Category
        $this->actingAs($superAdmin)->get('/admin/leads/categories')
            ->assertOk()
            ->assertSee('Category List')
            ->assertSee('Open Plot');

        $this->actingAs($superAdmin)->post('/admin/leads/categories', ['name' => 'Farmhouse'])
            ->assertRedirect(route('admin.leads.categories'));

        $cat = LeadCategory::query()->where('name', 'Farmhouse')->firstOrFail();
        $this->actingAs($superAdmin)->put("/admin/leads/categories/{$cat->id}", ['name' => 'Farmhouse Plot', 'is_active' => '1'])
            ->assertRedirect(route('admin.leads.categories'));
        $this->assertSame('Farmhouse Plot', $cat->fresh()->name);

        // 2. Add & Update Source
        $this->actingAs($superAdmin)->get('/admin/leads/sources')
            ->assertOk()
            ->assertSee('Source List');

        $this->actingAs($superAdmin)->post('/admin/leads/sources', ['name' => 'Newspaper Ad'])
            ->assertRedirect(route('admin.leads.sources'));
        $src = LeadSource::query()->where('name', 'Newspaper Ad')->firstOrFail();

        // 3. Add Lead
        $this->actingAs($superAdmin)->get('/admin/leads/create')
            ->assertOk()
            ->assertSee('Estimated Price')
            ->assertSee('Next Follow Up Date');

        $this->actingAs($superAdmin)->post('/admin/leads/create', [
            'lead_source_id' => $src->id,
            'lead_category_id' => $cat->id,
            'name' => 'Anil Kumar',
            'mobile' => '8318898756',
            'alternate_mobile' => '9811112233',
            'email' => 'anil@xyz.com',
            'estimated_price' => 1800000,
            'address' => 'Main Road',
            'country' => 'India',
            'state' => 'Bihar',
            'city' => 'Patna',
            'pincode' => '800001',
            'lead_date' => '2026-05-20',
            'follow_up_date' => '2026-05-28',
            'next_follow_up_date' => '2026-06-02',
            'status' => 'QUALIFIED',
            'priority' => 'High',
            'remark' => 'Client wants to visit with his friend',
        ])->assertRedirect(route('admin.leads.report'));

        $lead = Lead::query()->where('name', 'Anil Kumar')->firstOrFail();

        // 4. Lead Report Search & CSV Export
        $this->actingAs($superAdmin)->get('/admin/leads/report?name=Anil&status=QUALIFIED')
            ->assertOk()
            ->assertSee('Anil Kumar')
            ->assertSee('High')
            ->assertSee('Farmhouse Plot')
            ->assertSee('Client wants to visit with his friend');

        $this->actingAs($superAdmin)->get('/admin/leads/report?export=csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // 5. Log Follow Up & Follow-Up Report
        $this->actingAs($superAdmin)->post("/admin/leads/{$lead->id}/follow-up", [
            'follow_up_date' => '2026-06-02',
            'next_follow_up_date' => '2026-06-10',
            'status' => 'QUALIFIED',
            'priority' => 'High',
            'remark' => 'Confirmed site visit on Sunday',
        ])->assertRedirect();

        $this->actingAs($superAdmin)->get('/admin/leads/follow-ups?name=Anil')
            ->assertOk()
            ->assertSee('Follow-Up List')
            ->assertSee('Confirmed site visit on Sunday');
    }
}
