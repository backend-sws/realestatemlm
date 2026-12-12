<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Enums\KycStatus;
use App\Enums\PayoutStatus;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\AssociateBusinessLedger;
use App\Models\AssociateLoan;
use App\Models\Booking;
use App\Models\BrokerageReceipt;
use App\Models\CommissionLedger;
use App\Models\Lead;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Models\Plot;
use App\Models\Project;
use App\Models\SalePayment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFourPayoutsAndReversalsTest extends TestCase
{
    use RefreshDatabase;

    private function enableLivePayoutPolicy(User $superAdmin, float $minThreshold = 500.0): void
    {
        $this->actingAs($superAdmin)->put('/admin/settings/policy', [
            'company_name' => 'RealEstate MLM',
            'max_commission_cap' => 18,
            'qualification_period' => 'lifetime',
            'self_target_mode' => 'rank_upgrade_gate',
            'entry_rank_enabled' => '1',
            'payout_cycle' => 'MONTHLY',
            'min_payout_threshold' => $minThreshold,
            'live_payout_enabled' => '1',
            'reason' => 'Approved owner configuration for Phase 4 payout testing',
        ])->assertRedirect(route('admin.settings.index'));
    }

    private function createVerifiedSaleWithCommission(User $financeAdmin, Associate $seller, float $plotPrice, float $brokerage, string $suffix): Booking
    {
        $project = Project::query()->first() ?? Project::query()->create([
            'project_code' => 'PRJ-P4',
            'name' => 'Phase 4 Estate',
            'location' => 'West Corridor',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => "P4-{$suffix}",
            'area' => 1200,
            'unit' => 'sq.ft',
            'base_price' => $plotPrice,
            'status' => PlotStatus::SoldRegistered,
        ]);

        $lead = Lead::query()->create([
            'name' => "Buyer {$suffix}",
            'mobile' => '98555'.str_pad($suffix, 5, '0', STR_PAD_LEFT),
            'normalized_mobile' => '98555'.str_pad($suffix, 5, '0', STR_PAD_LEFT),
            'source' => 'DIRECT',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $financeAdmin->id,
        ]);

        $booking = Booking::query()->create([
            'booking_number' => 'BK-P4-'.$suffix.'-'.uniqid(),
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
            'due_amount' => $plotPrice,
            'paid_amount' => $plotPrice,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR-P4-'.$suffix,
            'receipt_number' => 'RCPT-P4-'.$suffix.'-'.uniqid(),
            'paid_at' => now(),
            'verified_by' => $financeAdmin->id,
        ]);

        BrokerageReceipt::query()->create([
            'booking_id' => $booking->id,
            'invoice_number' => 'INV-P4-'.$suffix.'-'.uniqid(),
            'gross_brokerage' => $brokerage,
            'gst_tax_component' => 0,
            'external_broker_share' => 0,
            'commissionable_brokerage' => $brokerage,
            'cleared_amount' => $brokerage,
            'cleared_date' => now()->toDateString(),
            'confirmed_by' => $financeAdmin->id,
        ]);

        $this->actingAs($financeAdmin)->post("/admin/commissions/{$booking->id}/generate")
            ->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));

        return $booking;
    }

    public function test_a15_payout_batch_reconciliation_with_tds_loan_deduction_and_super_admin_release(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();

        $seller = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();
        $seller->update([
            'pan_encrypted' => 'ABCDE1234F',
            'bank_account_encrypted' => '123456789012',
            'ifsc_code' => 'HDFC0001234',
            'bank_verified_at' => now(),
            'kyc_status' => KycStatus::Verified,
        ]);

        // Unverified downline must be put ON_HOLD during payout batch creation
        $unverifiedUser = User::query()->create([
            'name' => 'No KYC Seller',
            'email' => 'nokyc@test.com',
            'mobile' => '9833300011',
            'role' => UserRole::Associate,
            'status' => 'ACTIVE',
            'password' => bcrypt('Password@123'),
        ]);
        $noKycSeller = Associate::query()->create([
            'user_id' => $unverifiedUser->id,
            'associate_code' => 'RE-9999',
            'referral_code' => 'SPON-9999',
            'sponsor_id' => $seller->id,
            'kyc_status' => KycStatus::Pending,
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);

        $this->enableLivePayoutPolicy($superAdmin, 500.0);

        // Configure 5% TDS rule (active) + Contractual Loan (₹1,000 installment)
        $this->actingAs($financeAdmin)->post('/admin/payouts/rules', [
            'redirect_tab' => 'deductions',
            'code' => 'TDS_194H',
            'name' => 'Section 194H TDS 5%',
            'rule_type' => 'TDS',
            'rate_percent' => 5,
            'min_threshold_amount' => 1000,
            'requires_pan' => '1',
            'higher_rate_without_pan' => 20,
            'is_active' => '1',
            'reason' => 'CA signed off 5% TDS rule',
        ])->assertRedirect(route('admin.payouts.index', ['tab' => 'deductions']));

        $this->actingAs($financeAdmin)->post('/admin/payouts/loans', [
            'redirect_tab' => 'deductions',
            'associate_id' => $seller->id,
            'principal_amount' => 3000,
            'installment_amount' => 1000,
            'consent_reference' => 'SIGNED-LOAN-REF-001',
        ])->assertRedirect(route('admin.payouts.index', ['tab' => 'deductions']));

        // Generate sale for RE-1001 => ₹4,00,000 cleared brokerage * 5% = ₹20,000 Direct Commission
        $booking = $this->createVerifiedSaleWithCommission($financeAdmin, $seller, 2000000.0, 400000.0, '401');
        // Generate sale for noKycSeller => ₹1,00,000 * 5% = ₹5,000 Direct Commission (should be ON_HOLD in batch)
        $bookingNoKyc = $this->createVerifiedSaleWithCommission($financeAdmin, $noKycSeller, 1000000.0, 100000.0, '402');

        foreach (CommissionLedger::query()->get() as $entry) {
            $this->actingAs($financeAdmin)->patch("/admin/commissions/entries/{$entry->id}/decide", [
                'decision' => 'APPROVE',
                'reason' => 'Verified eligible',
            ])->assertRedirect(route('admin.commissions.index', ['tab' => 'ledger']));
        }

        // Create Draft Payout Batch
        $this->actingAs($financeAdmin)->post('/admin/payouts/batches', [
            'redirect_tab' => 'batches',
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
            'notes' => 'Monthly payout test batch',
        ])->assertRedirect(route('admin.payouts.index', ['tab' => 'batches']));

        $batch = PayoutBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(PayoutStatus::Draft, $batch->status);

        $sellerLine = PayoutLine::query()->where('payout_batch_id', $batch->id)->where('associate_id', $seller->id)->firstOrFail();
        $noKycLine = PayoutLine::query()->where('payout_batch_id', $batch->id)->where('associate_id', $noKycSeller->id)->firstOrFail();

        // Math Reconciliation (A15):
        // RE-1001 earns Direct ₹1,00,000 (5% of 20L paid) + Team Differential ₹20,000 (Rank 2: 7% - 5% = 2% of 10L downline paid) => Total ₹1,20,000.
        // TDS = 5% of ₹1,20,000 = ₹6,000. Loan = ₹1,000. Processing = ₹0. Payable = ₹1,13,000.
        $this->assertSame(100000.0, (float) $sellerLine->direct_income);
        $this->assertSame(20000.0, (float) $sellerLine->team_income);
        $this->assertSame(120000.0, (float) $sellerLine->total_income);
        $this->assertSame(6000.0, (float) $sellerLine->tds_amount);
        $this->assertSame(0.0, (float) $sellerLine->processing_charge);
        $this->assertSame(1000.0, (float) $sellerLine->loan_deduction);
        $this->assertSame(113000.0, (float) $sellerLine->payable_amount);
        $this->assertSame('READY', $sellerLine->paid_status);

        // No-KYC seller held in carry_forward with ₹0 payable
        $this->assertSame('ON_HOLD', $noKycLine->paid_status);
        $this->assertSame(0.0, (float) $noKycLine->payable_amount);
        $this->assertSame(50000.0, (float) $noKycLine->carry_forward);

        // Finance Admin CANNOT authorize batch release (Super Admin only)
        $this->actingAs($financeAdmin)->post("/admin/payouts/batches/{$batch->id}/authorize", [
            'reason' => 'Finance trying to self-authorize',
        ])->assertForbidden();

        // Disbursement BEFORE Super Admin authorization must fail
        $this->actingAs($financeAdmin)->patch("/admin/payouts/lines/{$sellerLine->id}/disburse", [
            'paid_status' => 'PAID',
            'payment_mode' => 'NEFT_IMPS',
            'bank_reference' => 'UTR-EARLY',
        ])->assertSessionHasErrors('business_rule');

        // Super Admin authorizes batch release
        $this->actingAs($superAdmin)->post("/admin/payouts/batches/{$batch->id}/authorize", [
            'redirect_tab' => 'batches',
            'reason' => 'Super Admin signed payout batch',
        ])->assertRedirect(route('admin.payouts.index', ['tab' => 'batches', 'batch_id' => $batch->id]));

        // Finance Admin marks RE-1001 line PAID and loan balance reduces ₹3,000 -> ₹2,000
        $this->actingAs($financeAdmin)->patch("/admin/payouts/lines/{$sellerLine->id}/disburse", [
            'redirect_tab' => 'batches',
            'paid_status' => 'PAID',
            'payment_mode' => 'NEFT_IMPS',
            'bank_reference' => 'UTR-PAY-9001',
        ])->assertRedirect(route('admin.payouts.index', ['tab' => 'batches', 'batch_id' => $batch->id]));

        $this->assertSame('PAID', $sellerLine->fresh()->paid_status);
        $loan = AssociateLoan::query()->where('associate_id', $seller->id)->firstOrFail();
        $this->assertSame(2000.0, (float) $loan->balance_amount);

        // Linked CommissionLedger rows marked PAID
        $this->assertSame(CommissionStatus::Paid, CommissionLedger::query()->where('booking_id', $booking->id)->firstOrFail()->status);
        $this->assertNotNull($bookingNoKyc);
    }

    public function test_a14_cancellation_posts_non_destructive_reversal_and_adjusts_next_batch(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();

        $seller = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();
        $seller->update([
            'pan_encrypted' => 'ABCDE1234F',
            'bank_account_encrypted' => '123456789012',
            'ifsc_code' => 'HDFC0001234',
            'bank_verified_at' => now(),
            'kyc_status' => KycStatus::Verified,
        ]);

        $this->enableLivePayoutPolicy($superAdmin, 500.0);

        // Booking 1: ₹1,00,000 brokerage * 5% = ₹5,000 commission -> Batch 1 Paid
        $booking1 = $this->createVerifiedSaleWithCommission($financeAdmin, $seller, 2000000.0, 100000.0, '501');
        $entry1 = CommissionLedger::query()->where('booking_id', $booking1->id)->firstOrFail();
        $this->actingAs($financeAdmin)->patch("/admin/commissions/entries/{$entry1->id}/decide", [
            'decision' => 'APPROVE',
            'reason' => 'Approve B1',
        ]);

        $this->actingAs($financeAdmin)->post('/admin/payouts/batches', [
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
        ]);
        $batch1 = PayoutBatch::query()->latest('id')->firstOrFail();
        $line1 = PayoutLine::query()->where('payout_batch_id', $batch1->id)->firstOrFail();
        $this->actingAs($superAdmin)->post("/admin/payouts/batches/{$batch1->id}/authorize", ['reason' => 'Auth B1']);
        $this->actingAs($financeAdmin)->patch("/admin/payouts/lines/{$line1->id}/disburse", [
            'paid_status' => 'PAID',
            'payment_mode' => 'NEFT_IMPS',
            'bank_reference' => 'UTR-B1',
        ]);

        // Now cancel Booking 1 => non-destructive REVERSAL posted in CommissionLedger & BusinessVolume; refund capped after ₹1,60,000 commission
        $this->actingAs($superAdmin)->post("/admin/bookings/{$booking1->id}/cancel", [
            'refund_amount' => 1840000,
            'reason' => 'Customer withdrew and received refund after commission deduction',
        ])->assertRedirect(route('admin.bookings.index'));

        // Original Paid row MUST STILL EXIST intact (A14 zero-delete rule)
        $this->assertSame(CommissionStatus::Paid, $entry1->fresh()->status);

        $revComm = CommissionLedger::query()
            ->where('booking_id', $booking1->id)
            ->where('income_type', IncomeType::Reversal->value)
            ->firstOrFail();
        $this->assertSame(-100000.0, (float) $revComm->amount);
        $this->assertSame($entry1->id, $revComm->reversal_of_id);

        $revVol = AssociateBusinessLedger::query()
            ->where('booking_id', $booking1->id)
            ->where('entry_type', 'REVERSAL')
            ->firstOrFail();
        $this->assertSame(-2000000.0, (float) $revVol->self_business_delta);

        // Booking 2: ₹30,00,000 paid * 5% = ₹1,50,000 -> Next Batch automatically claws back -₹1,00,000 in back_forward => Payable ₹50,000!
        $booking2 = $this->createVerifiedSaleWithCommission($financeAdmin, $seller, 3000000.0, 200000.0, '502');
        $entry2 = CommissionLedger::query()->where('booking_id', $booking2->id)->firstOrFail();
        $this->actingAs($financeAdmin)->patch("/admin/commissions/entries/{$entry2->id}/decide", [
            'decision' => 'APPROVE',
            'reason' => 'Approve B2',
        ]);

        $this->actingAs($financeAdmin)->post('/admin/payouts/batches', [
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->toDateString(),
        ]);
        $batch2 = PayoutBatch::query()->latest('id')->firstOrFail();
        $line2 = PayoutLine::query()->where('payout_batch_id', $batch2->id)->firstOrFail();

        $this->assertSame(150000.0, (float) $line2->direct_income);
        $this->assertSame(-100000.0, (float) $line2->back_forward);
        $this->assertSame(50000.0, (float) $line2->total_income);
        $this->assertSame(50000.0, (float) $line2->payable_amount);

        // Reports Hub & CSV export work for all 7 reports
        foreach (['sales', 'business_volume', 'genealogy', 'commission_detail', 'payout', 'reward', 'audit'] as $rep) {
            $this->actingAs($financeAdmin)->get("/admin/reports?report={$rep}")->assertOk();
        }
        $csvResponse = $this->actingAs($financeAdmin)->get('/admin/reports/export?report=payout')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csvResponse->streamedContent());
    }
}
