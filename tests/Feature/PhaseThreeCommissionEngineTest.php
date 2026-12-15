<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CommissionStatus;
use App\Enums\KycStatus;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\AssociateBusinessLedger;
use App\Models\Booking;
use App\Models\BrokerageReceipt;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\CommissionEngineService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeCommissionEngineTest extends TestCase
{
    use RefreshDatabase;

    private function createAssociateWithSponsor(string $code, string $email, string $mobile, ?Associate $sponsor = null): Associate
    {
        $user = User::query()->create([
            'name' => "Assoc {$code}",
            'email' => $email,
            'mobile' => $mobile,
            'role' => UserRole::Associate,
            'status' => 'ACTIVE',
            'password' => bcrypt('Password@123'),
        ]);

        return Associate::query()->create([
            'user_id' => $user->id,
            'associate_code' => $code,
            'referral_code' => "REF-{$code}",
            'sponsor_id' => $sponsor?->id,
            'kyc_status' => KycStatus::Verified,
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);
    }

    private function seedVolumeHistory(Associate $associate, Booking $dummyBooking, float $selfBusiness, float $groupBusiness): void
    {
        AssociateBusinessLedger::query()->create([
            'associate_id' => $associate->id,
            'booking_id' => $dummyBooking->id,
            'self_business_delta' => $selfBusiness,
            'group_business_delta' => $groupBusiness,
            'period_key' => 'LIFETIME',
            'entry_type' => 'CREDIT',
        ]);
    }

    private function makeEligibleBooking(User $actor, Associate $seller, float $plotPrice = 2000000.0, float $brokerage = 40000.0, string $plotSuffix = '101'): Booking
    {
        $project = Project::query()->first() ?? Project::query()->create([
            'project_code' => 'PRJ-P3',
            'name' => 'Phase 3 Township',
            'location' => 'East Corridor',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => "P3-{$plotSuffix}",
            'area' => 1200,
            'unit' => 'sq.ft',
            'base_price' => $plotPrice,
            'status' => PlotStatus::SoldRegistered,
        ]);

        $lead = Lead::query()->create([
            'name' => "Customer {$plotSuffix}",
            'mobile' => '98111'.str_pad($plotSuffix, 5, '0', STR_PAD_LEFT),
            'normalized_mobile' => '98111'.str_pad($plotSuffix, 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $actor->id,
        ]);

        $booking = Booking::query()->create([
            'booking_number' => 'BK-P3-'.$plotSuffix.'-'.uniqid(),
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'active_plot_id' => $plot->id,
            'seller_associate_id' => $seller->id,
            'agreed_price' => $plotPrice,
            'discount_amount' => 0,
            'token_amount' => $plotPrice,
            'registry_status' => 'VERIFIED',
            'registry_verified_at' => now(),
            'sale_verified_at' => now(),
            'status' => PlotStatus::SoldRegistered,
            'eligible_at' => now(),
        ]);

        SalePayment::query()->create([
            'booking_id' => $booking->id,
            'installment_no' => 1,
            'due_amount' => $brokerage,
            'paid_amount' => $brokerage,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR-'.$plotSuffix,
            'receipt_number' => 'RCPT-'.$plotSuffix.'-'.uniqid(),
            'paid_at' => now(),
            'verified_by' => $actor->id,
        ]);

        BrokerageReceipt::query()->create([
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-'.$plotSuffix.'-'.uniqid(),
            'gross_brokerage' => $brokerage,
            'gst_tax_component' => 0,
            'external_broker_share' => 0,
            'commissionable_brokerage' => $brokerage,
            'cleared_amount' => $brokerage,
            'cleared_date' => now()->toDateString(),
            'confirmed_by' => $actor->id,
        ]);

        return $booking;
    }

    public function test_a08_worked_example_40k_brokerage_calculates_exact_7200_chain_payout(): void
    {
        $this->seed(DatabaseSeeder::class);
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();

        // Build 8-level chain from top (Upline 7: 18%) down to Direct Seller (5%)
        $u7 = $this->createAssociateWithSponsor('U7', 'u7@test.com', '9800000007');
        $u6 = $this->createAssociateWithSponsor('U6', 'u6@test.com', '9800000006', $u7);
        $u5 = $this->createAssociateWithSponsor('U5', 'u5@test.com', '9800000005', $u6);
        $u4 = $this->createAssociateWithSponsor('U4', 'u4@test.com', '9800000004', $u5);
        $u3 = $this->createAssociateWithSponsor('U3', 'u3@test.com', '9800000003', $u4);
        $u2 = $this->createAssociateWithSponsor('U2', 'u2@test.com', '9800000002', $u3);
        $u1 = $this->createAssociateWithSponsor('U1', 'u1@test.com', '9800000001', $u2);
        $seller = $this->createAssociateWithSponsor('S1', 's1@test.com', '9800000000', $u1);

        // Anchor booking solely to attach historical qualifying business volumes
        $seedBooking = $this->makeEligibleBooking($financeAdmin, $u7, 1000000.0, 20000.0, '001');
        $this->seedVolumeHistory($u1, $seedBooking, 7500000, 12000000);       // 13%
        $this->seedVolumeHistory($u2, $seedBooking, 7500000, 12000000);       // 13%
        $this->seedVolumeHistory($u3, $seedBooking, 15000000, 60000000);      // 14%
        $this->seedVolumeHistory($u4, $seedBooking, 25000000, 120000000);     // 15%
        $this->seedVolumeHistory($u5, $seedBooking, 35000000, 260000000);     // 16%
        $this->seedVolumeHistory($u6, $seedBooking, 75000000, 510000000);     // 17%
        $this->seedVolumeHistory($u7, $seedBooking, 150000000, 1010000000);   // 18%

        // Target ₹20,00,000 sale with ₹40,000 cleared brokerage
        $targetBooking = $this->makeEligibleBooking($financeAdmin, $seller, 2000000.0, 40000.0, '108');

        $engine = app(CommissionEngineService::class);
        $preview = $engine->previewDistribution($targetBooking);

        $amountsByCode = collect($preview['lines'])->pluck('amount', 'associate_code')->all();

        $this->assertSame(2000.0, $amountsByCode['S1']); // 5%
        $this->assertSame(3200.0, $amountsByCode['U1']); // 13% - 5% = 8%
        $this->assertSame(0.0, $amountsByCode['U2']);    // 13% - 13% = 0%
        $this->assertSame(400.0, $amountsByCode['U3']);  // 14% - 13% = 1%
        $this->assertSame(400.0, $amountsByCode['U4']);  // 15% - 14% = 1%
        $this->assertSame(400.0, $amountsByCode['U5']);  // 16% - 15% = 1%
        $this->assertSame(400.0, $amountsByCode['U6']);  // 17% - 16% = 1%
        $this->assertSame(400.0, $amountsByCode['U7']);  // 18% - 17% = 1%
        $this->assertSame(400.0, $amountsByCode['COMP-1000']); // 1% fixed
        $this->assertSame(400.0, $amountsByCode['DIR-1002']);  // 1% fixed
        $this->assertSame(400.0, $amountsByCode['DIR-1001']);  // 1% fixed

        $this->assertSame(8400.0, $preview['total_payout']);
        $this->assertSame(31600.0, $preview['company_retained']);
    }

    public function test_a09_a10_a11_a12_differential_cap_self_exclusion_and_branch_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();

        $top = $this->createAssociateWithSponsor('TOP', 'top@test.com', '9800000101');
        $midLow = $this->createAssociateWithSponsor('MID', 'mid@test.com', '9800000102', $top);
        $seller = $this->createAssociateWithSponsor('SEL', 'sel@test.com', '9800000103', $midLow);
        $unrelated = $this->createAssociateWithSponsor('UNR', 'unr@test.com', '9800000104', $top);

        $seedBooking = $this->makeEligibleBooking($financeAdmin, $top, 500000.0, 10000.0, '201');
        $this->seedVolumeHistory($seller, $seedBooking, 3500000, 6000000);   // 11%
        $this->seedVolumeHistory($midLow, $seedBooking, 1000000, 600000);    // 7% (lower than seller!)
        $this->seedVolumeHistory($top, $seedBooking, 25000000, 120000000);   // 15%

        // Lower max cap temporarily to 12% to prove V1 configurable cap clamps total payout
        CompanySettings::query()->latest('policy_version')->firstOrFail()->update(['max_commission_cap' => 12.00]);

        $sale = $this->makeEligibleBooking($financeAdmin, $seller, 2000000.0, 50000.0, '202');

        $this->actingAs($financeAdmin)->post("/admin/commissions/{$sale->id}/generate")
            ->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));

        // A11: Seller got Self Business = 50,000 and Group Business = 0; Uplines got Group Business = 50,000; Unrelated branch got 0
        $sellerRow = AssociateBusinessLedger::query()->where('booking_id', $sale->id)->where('associate_id', $seller->id)->firstOrFail();
        $this->assertSame(50000.0, (float) $sellerRow->self_business_delta);
        $this->assertSame(0.0, (float) $sellerRow->group_business_delta);

        $midRow = AssociateBusinessLedger::query()->where('booking_id', $sale->id)->where('associate_id', $midLow->id)->firstOrFail();
        $this->assertSame(0.0, (float) $midRow->self_business_delta);
        $this->assertSame(50000.0, (float) $midRow->group_business_delta);

        // A12: Unrelated branch receives ZERO business credit & ZERO commission
        $this->assertFalse(AssociateBusinessLedger::query()->where('booking_id', $sale->id)->where('associate_id', $unrelated->id)->exists());
        $this->assertFalse(CommissionLedger::query()->where('booking_id', $sale->id)->where('associate_id', $unrelated->id)->exists());

        // A09 & A10: Seller 11% (₹5,500), midLow lower rank gets 0 (no row), top capped at 12% gets 1% diff (₹500) => total ₹6,000 (12% of ₹50,000)
        $sellerComm = CommissionLedger::query()->where('booking_id', $sale->id)->where('associate_id', $seller->id)->firstOrFail();
        $topComm = CommissionLedger::query()->where('booking_id', $sale->id)->where('associate_id', $top->id)->firstOrFail();
        $this->assertSame(5500.0, (float) $sellerComm->amount);
        $this->assertSame(500.0, (float) $topComm->amount);
        $this->assertFalse(CommissionLedger::query()->where('booking_id', $sale->id)->where('associate_id', $midLow->id)->exists());

        // A13: Repeat generation on same booking is idempotent (row count stays 5: seller + top + 3 fixed 1% leadership)
        $this->actingAs($financeAdmin)->post("/admin/commissions/{$sale->id}/generate")
            ->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));
        $this->assertSame(5, CommissionLedger::query()->where('booking_id', $sale->id)->count());
    }

    public function test_a06_and_a17_ineligible_blocked_and_approval_requires_live_payout_switch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();
        $seller = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-GATE',
            'name' => 'Safety Gate Park',
            'location' => 'South Ring',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'G-1',
            'area' => 1000,
            'unit' => 'sq.ft',
            'base_price' => 1000000,
            'status' => PlotStatus::Booked,
        ]);

        $lead = Lead::query()->create([
            'name' => 'Ineligible Buyer',
            'mobile' => '9822200011',
            'normalized_mobile' => '9822200011',
            'source' => 'DIRECT',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $superAdmin->id,
        ]);

        $ineligibleBooking = Booking::query()->create([
            'booking_number' => 'BK-INELIG-1',
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'seller_associate_id' => $seller->id,
            'agreed_price' => 1000000,
            'discount_amount' => 0,
            'token_amount' => 100000,
            'status' => PlotStatus::Booked,
            'eligible_at' => null,
        ]);

        // A06: Ineligible booking is blocked
        $this->actingAs($financeAdmin)->post("/admin/commissions/{$ineligibleBooking->id}/generate")
            ->assertSessionHasErrors('business_rule');

        // Make an eligible booking while live_payout_enabled is still false (NEEDS_CONFIGURATION)
        $eligible = $this->makeEligibleBooking($financeAdmin, $seller, 2000000.0, 40000.0, '309');

        $this->actingAs($financeAdmin)->post("/admin/commissions/{$eligible->id}/generate")
            ->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));

        $entry = CommissionLedger::query()->where('booking_id', $eligible->id)->firstOrFail();
        $this->assertSame(CommissionStatus::Pending, $entry->status);

        // Approval blocked while NEEDS_CONFIGURATION
        $this->actingAs($financeAdmin)->patch("/admin/commissions/entries/{$entry->id}/decide", [
            'decision' => 'APPROVE',
            'reason' => 'Premature approval attempt',
        ])->assertSessionHasErrors('business_rule');

        // Configure policy & enable live payouts
        $this->actingAs($superAdmin)->put('/admin/settings/policy', [
            'company_name' => 'RealEstate MLM',
            'max_commission_cap' => 18,
            'qualification_period' => 'lifetime',
            'self_target_mode' => 'rank_upgrade_gate',
            'entry_rank_enabled' => '1',
            'payout_cycle' => 'MONTHLY',
            'min_payout_threshold' => 1000,
            'live_payout_enabled' => '1',
            'reason' => 'Owner confirmed all Section 14 rules',
        ])->assertRedirect(route('admin.settings.index'));

        $this->actingAs($financeAdmin)->patch("/admin/commissions/entries/{$entry->id}/decide", [
            'decision' => 'APPROVE',
            'reason' => 'Cleared brokerage and KYC verified',
        ])->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));

        $this->assertSame(CommissionStatus::Approved, $entry->fresh()->status);

        // Visiting Finance Commissions UI tabs works cleanly
        $this->actingAs($financeAdmin)->get('/admin/commissions?tab=preview')->assertOk()->assertSee('Differential Payout Preview');
        $this->actingAs($financeAdmin)->get('/admin/commissions?tab=ledger')->assertOk()->assertSee($entry->idempotency_key);
        $this->actingAs($financeAdmin)->get('/admin/commissions?tab=volume')->assertOk()->assertSee('Self &amp; Group Business Volume Ledger', false);
    }

    public function test_leadership_accounts_cannot_sell_plots_and_see_full_downline_tree(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $director1 = Associate::query()->where('associate_code', 'DIR-1001')->firstOrFail();
        $director2 = Associate::query()->where('associate_code', 'DIR-1002')->firstOrFail();
        $companyId = Associate::query()->where('associate_code', 'COMP-1000')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-LDR',
            'name' => 'Leadership Park',
            'location' => 'Central Ave',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'L-101',
            'block_sector' => 'L',
            'area' => 1000,
            'unit' => 'SQ_FT',
            'base_price' => 1000000,
            'status' => PlotStatus::Available,
        ]);

        foreach ([$director1, $director2, $companyId] as $leader) {
            $this->actingAs($superAdmin)->post(route('admin.bookings.new.store'), [
                'booking_date' => now()->toDateString(),
                'customer_name' => 'Blocked Buyer',
                'mobile' => '9876500000',
                'seller_associate_id' => $leader->id,
                'project_id' => $project->id,
                'plot_id' => $plot->id,
                'rate_per_sqft' => 1000,
                'total_amount' => 1000000,
                'booking_amount' => 100000,
                'paid_amount' => 100000,
                'payment_mode' => 'UPI',
                'payment_date' => now()->toDateString(),
            ])->assertSessionHasErrors('seller_associate_id');
        }

        // Director 1 can log into the Associate Portal and see the entire downline tree including RE-1001
        $this->actingAs($director1->user)
            ->get(route('associate.dashboard', ['tab' => 'network']))
            ->assertOk()
            ->assertSee('DIR-1001')
            ->assertSee('DIR-1002')
            ->assertSee('COMP-1000')
            ->assertSee('RE-1001')
            ->assertDontSee('+ Register Client Lead');
    }
}
