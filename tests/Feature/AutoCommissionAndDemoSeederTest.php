<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CommissionStatus;
use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\AssociateBusinessLedger;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutoCommissionAndDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_commission_and_volume_auto_generate_when_sale_becomes_eligible(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        // Enable Live Payout Policy
        CompanySettings::query()->latest('policy_version')->firstOrFail()->update([
            'entry_rank_enabled' => true,
            'live_payout_enabled' => true,
        ]);

        // Create a Rank 2 upline sponsor & Seller child
        $childUser = User::query()->create([
            'name' => 'Auto Seller',
            'email' => 'autoseller@test.com',
            'mobile' => '9811100222',
            'role' => UserRole::Associate,
            'status' => 'ACTIVE',
            'password' => bcrypt('Password@123'),
        ]);

        $childAssoc = Associate::query()->create([
            'user_id' => $childUser->id,
            'associate_code' => 'AUTO-S1',
            'referral_code' => 'SPON-AUTO',
            'sponsor_id' => $rootAssoc->id,
            'kyc_status' => KycStatus::Verified,
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);

        $project = Project::query()->create([
            'project_code' => 'PRJ-AUTO',
            'name' => 'Auto Estate',
            'location' => 'East Corridor',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'AU-1',
            'area' => 1000,
            'unit' => 'sq.ft',
            'base_price' => 1000000,
            'status' => 'AVAILABLE',
        ]);

        $this->actingAs($salesAdmin)->post('/admin/leads', [
            'name' => 'Auto Buyer',
            'mobile' => '9876540001',
            'source' => 'DIRECT',
            'consent_given' => '1',
        ]);
        $lead = Lead::query()->where('normalized_mobile', '9876540001')->firstOrFail();

        $this->actingAs($salesAdmin)->post('/admin/bookings', [
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $childAssoc->id,
            'agreed_price' => 1000000,
            'token_amount' => 1000000,
            'payment_mode' => 'BANK_TRANSFER',
        ])->assertRedirect(route('admin.bookings.index'));

        $booking = Booking::query()->where('plot_id', $plot->id)->firstOrFail();

        // Record brokerage first (still not verified) -> 0 commissions yet
        $this->actingAs($financeAdmin)->post('/admin/brokerage', [
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-AUTO-1',
            'gross_brokerage' => 40000,
            'cleared_date' => now()->toDateString(),
        ])->assertRedirect(route('admin.brokerage.index'));

        $this->assertSame(0, CommissionLedger::query()->where('booking_id', $booking->id)->count());

        // Sales Admin verifies sale -> crosses eligibility gate -> auto-generates Volume & Commission WITHOUT calling /generate!
        $this->actingAs($salesAdmin)->patch("/admin/bookings/{$booking->id}/verify", [
            'registry_status' => 'VERIFIED',
            'verify_sale' => '1',
            'notes' => 'Auto commission trigger check',
        ])->assertRedirect(route('admin.bookings.index'));

        $this->assertTrue($booking->fresh()->isCommissionEligible());

        // Seller gets Self Business = 10,00,000, Root gets Group Business = 10,00,000
        $this->assertDatabaseHas('associate_business_ledgers', [
            'booking_id' => $booking->id,
            'associate_id' => $childAssoc->id,
            'self_business_delta' => 1000000.00,
            'group_business_delta' => 0.00,
        ]);
        $this->assertDatabaseHas('associate_business_ledgers', [
            'booking_id' => $booking->id,
            'associate_id' => $rootAssoc->id,
            'self_business_delta' => 0.00,
            'group_business_delta' => 1000000.00,
        ]);

        // Commission auto-created in ELIGIBLE state (Seller 5% = ₹2,000; Root 7% - 5% = 2% = ₹800)
        $sellerLedger = CommissionLedger::query()->where('booking_id', $booking->id)->where('associate_id', $childAssoc->id)->firstOrFail();
        $rootLedger = CommissionLedger::query()->where('booking_id', $booking->id)->where('associate_id', $rootAssoc->id)->firstOrFail();

        $this->assertSame(2000.0, (float) $sellerLedger->amount);
        $this->assertSame(800.0, (float) $rootLedger->amount);
        $this->assertSame(CommissionStatus::Eligible, $sellerLedger->status);
    }

    public function test_demo_workspace_seeder_populates_complete_tree_commissions_and_customer_portal(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);

        $rootUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $customerUser = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();

        $this->assertGreaterThanOrEqual(5, Associate::query()->count());
        $this->assertDatabaseHas('bookings', ['booking_number' => 'BK-DEMO-101']);
        $this->assertDatabaseHas('bookings', ['booking_number' => 'BK-DEMO-102']);
        $this->assertDatabaseHas('payout_batches', ['batch_code' => 'PAY-DEMO-01']);
        $this->assertGreaterThan(0, CommissionLedger::query()->count());
        $this->assertGreaterThan(0, AssociateBusinessLedger::query()->count());

        // Root Associate sees multi-level tree & referred customer
        $this->actingAs($rootUser)->get('/associate/dashboard?tab=network')
            ->assertOk()
            ->assertSee('RE-1002')
            ->assertSee('RE-1004')
            ->assertSee('RE-1005');

        // Customer sees purchased & partially paid bookings + available plots for sale
        $this->actingAs($customerUser)->get('/customer/dashboard?tab=bookings')
            ->assertOk()
            ->assertSee('BK-DEMO-101')
            ->assertSee('BK-DEMO-103');

        $this->actingAs($customerUser)->get('/customer/dashboard?tab=plots')
            ->assertOk()
            ->assertSee('A-104')
            ->assertSee('R-201');
    }
}
