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
            'agreed_price' => 1800000,
            'token_amount' => 0,
            'payment_mode' => 'BANK_TRANSFER',
        ])->assertRedirect(route('admin.bookings.index'));

        $booking = Booking::query()->where('plot_id', $plot->id)->firstOrFail();

        // Zero paid -> 0 commissions yet
        $this->assertSame(0, CommissionLedger::query()->where('booking_id', $booking->id)->count());

        // Installment 1: Customer pays ₹3,00,000 -> auto-generates Volume & Commission on ₹3,00,000!
        $this->actingAs($financeAdmin)->post("/admin/bookings/{$booking->id}/payments", [
            'paid_amount' => 300000,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR-AUTO-1',
        ])->assertRedirect(route('admin.bookings.index'));

        $this->assertTrue($booking->fresh()->isCommissionEligible());

        // Installment 2: Customer pays ₹7,00,000 -> auto-generates incremental Volume & Commission on ₹7,00,000 (total ₹10,00,000)!
        $this->actingAs($financeAdmin)->post("/admin/bookings/{$booking->id}/payments", [
            'paid_amount' => 700000,
            'payment_mode' => 'UPI',
            'bank_reference' => 'UPI-AUTO-2',
        ])->assertRedirect(route('admin.bookings.index'));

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

        // Commission auto-created across installments:
        // Installment 1 (₹3L): Seller 5% = ₹15,000; Root ranked up to 7% after ₹3L Group Volume
        // Installment 2 (₹7L): Seller 5% = ₹35,000 (Total ₹50,000); Root 7% - 5% = 2% of ₹7L = ₹14,000
        $sellerTotal = (float) CommissionLedger::query()->where('booking_id', $booking->id)->where('associate_id', $childAssoc->id)->sum('amount');
        $rootTotal = (float) CommissionLedger::query()->where('booking_id', $booking->id)->where('associate_id', $rootAssoc->id)->sum('amount');
        $sellerLedger = CommissionLedger::query()->where('booking_id', $booking->id)->where('associate_id', $childAssoc->id)->firstOrFail();

        $this->assertSame(50000.0, $sellerTotal);
        $this->assertSame(14000.0, $rootTotal);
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
