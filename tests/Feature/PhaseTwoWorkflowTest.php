<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_a04_duplicate_lead_normalized_mobile_is_flagged_and_resolved_by_sales_admin(): void
    {
        $this->seed(DatabaseSeeder::class);
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();

        $this->actingAs($salesAdmin)->post('/admin/leads', [
            'name' => 'Vikram Rao',
            'mobile' => '+91 98123-45678',
            'email' => 'Vikram@Example.com',
            'source' => 'WALK_IN',
            'consent_given' => '1',
        ])->assertRedirect(route('admin.leads.index'));

        $this->actingAs($salesAdmin)->post('/admin/leads', [
            'name' => 'Vikram Duplicate',
            'mobile' => '09812345678',
            'email' => 'other@example.com',
            'source' => 'REFERRAL',
            'consent_given' => '1',
        ])->assertRedirect(route('admin.leads.index'));

        $original = Lead::query()->where('name', 'Vikram Rao')->firstOrFail();
        $duplicate = Lead::query()->where('name', 'Vikram Duplicate')->firstOrFail();

        $this->assertSame('NEW', $original->status);
        $this->assertSame('DUPLICATE_PENDING', $duplicate->status);
        $this->assertSame($original->id, $duplicate->duplicate_of_lead_id);

        $this->actingAs($salesAdmin)->patch("/admin/leads/{$duplicate->id}/resolve-duplicate", [
            'decision' => 'MERGE_CLOSE',
            'resolution_notes' => 'Original associate retains first-touch ownership.',
        ])->assertRedirect(route('admin.leads.index'));

        $this->assertSame('CLOSED', $duplicate->fresh()->status);
    }

    public function test_a05_double_booking_of_same_plot_is_blocked(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $seller = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/projects', [
            'project_code' => 'PRJ-TEST',
            'name' => 'Emerald Test Enclave',
            'location' => 'East Bypass Corridor',
            'rera_status' => 'REGISTERED',
            'rera_number' => 'RERA-001',
            'status' => 'ACTIVE',
            'is_featured_on_landing' => '1',
        ])->assertRedirect(route('admin.projects.index'));

        $project = Project::query()->where('project_code', 'PRJ-TEST')->firstOrFail();

        $this->actingAs($superAdmin)->post("/admin/projects/{$project->id}/plots", [
            'plot_number' => 'A-101',
            'area' => 1200,
            'unit' => 'sq.ft',
            'facing' => 'East',
            'base_price' => 2000000,
        ])->assertRedirect(route('admin.projects.show', $project));

        $plot = Plot::query()->where('plot_number', 'A-101')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/leads', [
            'name' => 'Buyer One',
            'mobile' => '9876500001',
            'source' => 'DIRECT',
            'consent_given' => '1',
        ]);
        $this->actingAs($superAdmin)->post('/admin/leads', [
            'name' => 'Buyer Two',
            'mobile' => '9876500002',
            'source' => 'DIRECT',
            'consent_given' => '1',
        ]);

        $lead1 = Lead::query()->where('normalized_mobile', '9876500001')->firstOrFail();
        $lead2 = Lead::query()->where('normalized_mobile', '9876500002')->firstOrFail();

        // First booking succeeds
        $this->actingAs($superAdmin)->post('/admin/bookings', [
            'customer_lead_id' => $lead1->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $seller->id,
            'agreed_price' => 2000000,
            'token_amount' => 100000,
            'payment_mode' => 'BANK_TRANSFER',
        ])->assertRedirect(route('admin.bookings.index'));

        $this->assertSame(PlotStatus::PartiallyPaid, $plot->fresh()->status);

        // Second booking on the same plot is blocked
        $this->actingAs($superAdmin)->from('/admin/bookings')->post('/admin/bookings', [
            'customer_lead_id' => $lead2->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $seller->id,
            'agreed_price' => 2000000,
            'token_amount' => 100000,
            'payment_mode' => 'BANK_TRANSFER',
        ])->assertSessionHasErrors('business_rule');

        $this->assertSame(1, Booking::query()->where('plot_id', $plot->id)->count());
    }

    public function test_a06_and_a07_eligibility_requires_full_payment_sale_verification_and_cleared_brokerage(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();
        $projectManager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();
        $seller = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $this->actingAs($projectManager)->post('/admin/projects', [
            'project_code' => 'PRJ-E2E',
            'name' => 'Royal Enclave',
            'location' => 'Ring Road Sector',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
            'is_featured_on_landing' => '1',
        ]);
        $project = Project::query()->where('project_code', 'PRJ-E2E')->firstOrFail();

        $this->actingAs($projectManager)->post("/admin/projects/{$project->id}/plots", [
            'plot_number' => 'B-202',
            'area' => 1500,
            'unit' => 'sq.ft',
            'base_price' => 2000000,
        ]);
        $plot = Plot::query()->where('plot_number', 'B-202')->firstOrFail();

        // Landing page shows featured live project & available plot count
        $this->get('/')->assertSee('Royal Enclave')->assertSee('1 Plots Available');

        $this->actingAs($superAdmin)->post('/admin/leads', [
            'name' => 'Eligible Buyer',
            'mobile' => '9876511111',
            'source' => 'DIRECT',
            'consent_given' => '1',
        ]);
        $lead = Lead::query()->where('normalized_mobile', '9876511111')->firstOrFail();

        $this->actingAs($superAdmin)->post('/admin/bookings', [
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $seller->id,
            'agreed_price' => 2000000,
            'token_amount' => 200000,
            'payment_mode' => 'BANK_TRANSFER',
        ]);
        $booking = Booking::query()->where('plot_id', $plot->id)->firstOrFail();

        // A06: Booking with token alone is NOT commission eligible
        $this->assertFalse($booking->fresh()->isCommissionEligible());

        // Complete remaining payment
        $this->actingAs($financeAdmin)->post("/admin/bookings/{$booking->id}/payments", [
            'paid_amount' => 1800000,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR123456',
        ]);
        $this->assertFalse($booking->fresh()->isCommissionEligible());

        // Verify sale
        $this->actingAs($superAdmin)->patch("/admin/bookings/{$booking->id}/verify", [
            'registry_status' => 'VERIFIED',
            'verify_sale' => '1',
            'notes' => 'All buyer and RERA docs verified',
        ]);
        $this->assertFalse($booking->fresh()->isCommissionEligible());

        // Role guard: Project Manager cannot confirm brokerage
        $this->actingAs($projectManager)->post('/admin/brokerage', [
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-UNAUTH',
            'gross_brokerage' => 47200,
            'cleared_date' => now()->toDateString(),
        ])->assertStatus(403);

        // A07: Finance confirms brokerage = 47200 gross - 7200 GST = 40000 commissionable base
        $this->actingAs($financeAdmin)->post('/admin/brokerage', [
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-2026-001',
            'gross_brokerage' => 47200,
            'gst_tax_component' => 7200,
            'external_broker_share' => 0,
            'cleared_date' => now()->toDateString(),
        ])->assertRedirect(route('admin.brokerage.index'));

        $booking->refresh();
        $this->assertSame(40000.0, $booking->totalClearedBrokerage());
        $this->assertTrue($booking->isCommissionEligible());
    }
}
