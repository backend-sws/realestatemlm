<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Enums\KycStatus;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\SalePayment;
use App\Models\User;
use App\Services\BookingService;
use App\Services\CommissionEngineService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseThreeCommissionEngineTest extends TestCase
{
    use RefreshDatabase;

    private function createDirectAssociate(string $code, string $email, string $mobile, float $rate = 5.0): Associate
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
            'referral_code' => $code,
            'sponsor_id' => null,
            'commission_rate' => $rate,
            'kyc_status' => KycStatus::Verified,
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);
    }

    private function makeEligibleBooking(
        User $actor,
        Associate $seller,
        float $plotPrice = 2000000.0,
        float $paidAmount = 400000.0,
        string $plotSuffix = '101',
        ?float $projectRate = null,
        ?float $plotRate = null,
        ?float $bookingRate = null,
    ): Booking {
        $project = Project::query()->create([
            'project_code' => 'PRJ-'.$plotSuffix.'-'.uniqid(),
            'name' => 'Phase 3 Township '.$plotSuffix,
            'location' => 'East Corridor',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
            'commission_rate' => $projectRate,
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => "P3-{$plotSuffix}",
            'area' => 1200,
            'unit' => 'sq.ft',
            'base_price' => $plotPrice,
            'commission_rate' => $plotRate,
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
            'commission_rate' => $bookingRate,
            'agreed_price' => $plotPrice,
            'discount_amount' => 0,
            'token_amount' => $paidAmount,
            'registry_status' => 'VERIFIED',
            'registry_verified_at' => now(),
            'sale_verified_at' => now(),
            'status' => PlotStatus::SoldRegistered,
            'eligible_at' => now(),
        ]);

        SalePayment::query()->create([
            'booking_id' => $booking->id,
            'installment_no' => 1,
            'due_amount' => $paidAmount,
            'paid_amount' => $paidAmount,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR-'.$plotSuffix,
            'receipt_number' => 'RCPT-'.$plotSuffix.'-'.uniqid(),
            'paid_at' => now(),
            'verified_by' => $actor->id,
        ]);

        return $booking;
    }

    public function test_direct_associate_commission_calculates_on_verified_payments_with_plot_project_associate_priority(): void
    {
        $this->seed(DatabaseSeeder::class);
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();
        $engine = app(CommissionEngineService::class);

        $seller = $this->createDirectAssociate('S1', 's1@test.com', '9800000001', rate: 6.00);

        // 1. Falls back to Associate rate (6%) -> 6% of ₹4,00,000 = ₹24,000
        $b1 = $this->makeEligibleBooking($financeAdmin, $seller, 2000000.0, 400000.0, '101');
        $p1 = $engine->previewDistribution($b1);
        $this->assertSame(6.0, $p1['resolved_rate']);
        $this->assertSame(24000.0, $p1['total_payout']);
        $this->assertCount(1, $p1['lines']);
        $this->assertSame(IncomeType::Direct, $p1['lines'][0]['income_type']);

        // 2. Project rate (7.5%) overrides Associate rate (6%) -> ₹30,000
        $b2 = $this->makeEligibleBooking($financeAdmin, $seller, 2000000.0, 400000.0, '102', projectRate: 7.50);
        $p2 = $engine->previewDistribution($b2);
        $this->assertSame(7.5, $p2['resolved_rate']);
        $this->assertSame(30000.0, $p2['total_payout']);

        // 3. Plot rate (9%) overrides Project rate (7.5%) -> ₹36,000
        $b3 = $this->makeEligibleBooking($financeAdmin, $seller, 2000000.0, 400000.0, '103', projectRate: 7.50, plotRate: 9.00);
        $p3 = $engine->previewDistribution($b3);
        $this->assertSame(9.0, $p3['resolved_rate']);
        $this->assertSame(36000.0, $p3['total_payout']);

        // 4. Booking snapshot rate (11%) overrides Plot rate (9%) -> ₹44,000
        $b4 = $this->makeEligibleBooking($financeAdmin, $seller, 2000000.0, 400000.0, '104', projectRate: 7.50, plotRate: 9.00, bookingRate: 11.00);
        $this->actingAs($financeAdmin)->post("/admin/commissions/{$b4->id}/generate")
            ->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));

        $this->assertSame(1, CommissionLedger::query()->where('booking_id', $b4->id)->count());
        $ledger = CommissionLedger::query()->where('booking_id', $b4->id)->firstOrFail();
        $this->assertSame(44000.0, (float) $ledger->amount);
        $this->assertSame(IncomeType::Direct, $ledger->income_type);

        // Idempotent repeat generation creates zero duplicates
        $this->actingAs($financeAdmin)->post("/admin/commissions/{$b4->id}/generate")
            ->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));
        $this->assertSame(1, CommissionLedger::query()->where('booking_id', $b4->id)->count());
    }

    public function test_future_commission_rate_increase_protects_existing_bookings_while_applying_to_new_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $seller = $this->createDirectAssociate('S2', 's2@test.com', '9800000002', rate: 5.00);

        $project = Project::query()->create([
            'project_code' => 'PRJ-FUT',
            'name' => 'Future Rate Park',
            'location' => 'North Ring',
            'status' => 'ACTIVE',
        ]);
        $plot1 = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'F-1',
            'area' => 1000,
            'unit' => 'sq.ft',
            'base_price' => 1000000,
            'status' => PlotStatus::Available,
        ]);
        $plot2 = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'F-2',
            'area' => 1000,
            'unit' => 'sq.ft',
            'base_price' => 1000000,
            'status' => PlotStatus::Available,
        ]);
        $lead = Lead::query()->create([
            'name' => 'Rate Test Buyer',
            'mobile' => '9811199900',
            'normalized_mobile' => '9811199900',
            'source' => 'DIRECT',
            'status' => 'NEW',
            'consent_given' => true,
            'created_by' => $superAdmin->id,
        ]);

        $bookingService = app(BookingService::class);

        // Booking 1 created while seller is at 5% -> snapshots 5.00% on Booking 1
        $res1 = $bookingService->createBooking($superAdmin, [
            'plot_id' => $plot1->id,
            'customer_lead_id' => $lead->id,
            'seller_associate_id' => $seller->id,
            'agreed_price' => 1000000,
            'token_amount' => 100000,
            'payment_mode' => 'UPI',
        ]);
        $this->assertTrue($res1->success);
        /** @var Booking $bk1 */
        $bk1 = $res1->data;
        $this->assertSame(5.0, (float) $bk1->commission_rate);

        // Admin increases seller rate from 5% -> 8% for future sales
        $seller->update(['commission_rate' => 8.00]);

        // Booking 2 picks up new 8% while Booking 1 keeps its 5% snapshot
        $res2 = $bookingService->createBooking($superAdmin, [
            'plot_id' => $plot2->id,
            'customer_lead_id' => $lead->id,
            'seller_associate_id' => $seller->id,
            'agreed_price' => 1000000,
            'token_amount' => 100000,
            'payment_mode' => 'UPI',
        ]);
        $this->assertTrue($res2->success);
        /** @var Booking $bk2 */
        $bk2 = $res2->data;

        $this->assertSame(5.0, $bk1->fresh()->resolvedCommissionRate());
        $this->assertSame(8.0, $bk2->fresh()->resolvedCommissionRate());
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

        // Ineligible booking is blocked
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
            'company_name' => 'RealEstate Network',
            'default_commission_rate' => 5.00,
            'max_commission_cap' => 25,
            'payout_cycle' => 'MONTHLY',
            'min_payout_threshold' => 1000,
            'live_payout_enabled' => '1',
            'reason' => 'Owner enabled live payouts for direct commissions',
        ])->assertRedirect(route('admin.settings.index'));

        $this->actingAs($financeAdmin)->patch("/admin/commissions/entries/{$entry->id}/decide", [
            'decision' => 'APPROVE',
            'reason' => 'Verified payment and KYC',
        ])->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));

        $this->assertSame(CommissionStatus::Approved, $entry->fresh()->status);

        // Visiting Finance Commissions UI tabs works cleanly
        $this->actingAs($financeAdmin)->get('/admin/commissions?tab=preview')->assertOk()->assertSee('Direct Commission Payout Preview');
        $this->actingAs($financeAdmin)->get('/admin/commissions?tab=ledger')->assertOk()->assertSee($entry->idempotency_key);
    }
}
