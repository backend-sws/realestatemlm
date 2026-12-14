<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Enums\PayoutStatus;
use App\Enums\PlotStatus;
use App\Enums\RewardClaimStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Associate;
use App\Models\AssociateBusinessLedger;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Models\Plot;
use App\Models\Project;
use App\Models\RankSlab;
use App\Models\RewardClaim;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\RankQualificationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveAssociatePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_a16_associate_portal_enforces_downline_privacy_and_supports_tabs(): void
    {
        $this->seed(DatabaseSeeder::class);
        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();

        $downUser = User::query()->create([
            'name' => 'Private Downline Member',
            'email' => 'secretdownline@test.com',
            'mobile' => '9899900099',
            'role' => UserRole::Associate,
            'status' => 'ACTIVE',
            'password' => bcrypt('Password@123'),
        ]);

        Associate::query()->create([
            'user_id' => $downUser->id,
            'associate_code' => 'DOWN-99',
            'referral_code' => 'REF-DOWN99',
            'sponsor_id' => $rootAssoc->id,
            'kyc_status' => KycStatus::Verified,
            'pan_encrypted' => 'SECRETPAN9',
            'bank_account_encrypted' => '999988887777',
            'ifsc_code' => 'SBIN0009999',
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);

        foreach (['overview', 'profile', 'direct-members', 'downline-members', 'network', 'leads', 'income', 'rewards', 'support'] as $tab) {
            $this->actingAs($assocUser)->get("/associate/dashboard?tab={$tab}")->assertOk();
        }

        // A16 Strict Cross-Member Privacy: Upline sees code & name, NEVER downline PAN, bank, IFSC, email, or mobile
        foreach (['direct-members', 'downline-members', 'network'] as $genealogyTab) {
            $this->actingAs($assocUser)->get("/associate/dashboard?tab={$genealogyTab}")
                ->assertOk()
                ->assertSee('DOWN-99')
                ->assertSee('Private Downline Member')
                ->assertDontSee('SECRETPAN9')
                ->assertDontSee('999988887777')
                ->assertDontSee('SBIN0009999')
                ->assertDontSee('secretdownline@test.com')
                ->assertDontSee('9899900099');
        }

        // Associate can register their own client lead
        $this->actingAs($assocUser)->post('/associate/leads', [
            'name' => 'Portal Client One',
            'mobile' => '+91 9811122233',
            'city' => 'Patna',
        ])->assertRedirect(route('associate.dashboard', ['tab' => 'leads']));

        $lead = Lead::query()->where('normalized_mobile', '9811122233')->firstOrFail();
        $this->assertSame($rootAssoc->id, $lead->owner_associate_id);

        // Staff user is blocked from associate-only portal routes with 403
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $this->actingAs($superAdmin)->get('/associate/dashboard')->assertForbidden();
    }

    public function test_associate_reward_claim_announcements_and_support_ticket_lifecycle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $assoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();
        $assoc->update(['kyc_status' => KycStatus::Verified, 'status' => 'ACTIVE']);

        // Verified plot sale + qualifying Rank 1 volume (self >= 6,00,000, group >= 0)
        $project = Project::query()->create([
            'project_code' => 'PRJ-P5',
            'name' => 'Portal Heights',
            'location' => 'Central Zone',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);
        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'P5-1',
            'area' => 1200,
            'unit' => 'sq.ft',
            'base_price' => 800000,
            'status' => PlotStatus::SoldRegistered,
        ]);
        $lead = Lead::query()->create([
            'name' => 'Reward Client',
            'mobile' => '9877700112',
            'normalized_mobile' => '9877700112',
            'source' => 'DIRECT',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $superAdmin->id,
        ]);
        $booking = Booking::query()->create([
            'booking_number' => 'BK-P5-1',
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'active_plot_id' => $plot->id,
            'seller_associate_id' => $assoc->id,
            'agreed_price' => 800000,
            'discount_amount' => 0,
            'token_amount' => 800000,
            'sale_verified_at' => now(),
            'status' => PlotStatus::SoldRegistered,
        ]);
        AssociateBusinessLedger::query()->create([
            'associate_id' => $assoc->id,
            'booking_id' => $booking->id,
            'self_business_delta' => 800000,
            'group_business_delta' => 0,
            'period_key' => 'LIFETIME',
            'entry_type' => 'CREDIT',
        ]);

        $rank1 = RankSlab::query()->where('rank_level', 1)->firstOrFail();

        // Associate claims Rank 1 reward
        $this->actingAs($assocUser)->post("/associate/rewards/{$rank1->id}/claim")
            ->assertRedirect(route('associate.dashboard', ['tab' => 'rewards']));

        $claim = RewardClaim::query()->where('associate_id', $assoc->id)->where('rank_slab_id', $rank1->id)->firstOrFail();
        $this->assertSame(RewardClaimStatus::Eligible, $claim->status);

        // Duplicate claim blocked
        $this->actingAs($assocUser)->post("/associate/rewards/{$rank1->id}/claim")
            ->assertSessionHasErrors('business_rule');

        // Admin approves and marks delivered with delivery proof
        $this->actingAs($superAdmin)->patch("/admin/engagement/rewards/{$claim->id}/decide", [
            'status' => RewardClaimStatus::Approved->value,
            'reason' => 'Volume and KYC verified',
        ])->assertRedirect(route('admin.engagement.index', ['tab' => 'rewards']));

        $this->actingAs($superAdmin)->patch("/admin/engagement/rewards/{$claim->id}/decide", [
            'status' => RewardClaimStatus::Delivered->value,
            'delivery_proof' => 'POD-COURIER-7788',
            'reason' => 'Handed over at branch',
        ])->assertRedirect(route('admin.engagement.index', ['tab' => 'rewards']));

        $this->assertSame(RewardClaimStatus::Delivered, $claim->fresh()->status);
        $this->assertSame('POD-COURIER-7788', $claim->fresh()->delivery_proof);

        // Super Admin publishes announcement -> visible on Associate Portal
        $this->actingAs($superAdmin)->post('/admin/engagement/announcements', [
            'title' => 'New Highway Corridor Open',
            'category' => 'LAUNCH',
            'body' => 'Site visits start Monday 10 AM.',
            'is_pinned' => '1',
        ])->assertRedirect(route('admin.engagement.index', ['tab' => 'announcements']));

        $this->assertTrue(Announcement::query()->where('title', 'New Highway Corridor Open')->exists());
        $this->actingAs($assocUser)->get('/associate/dashboard?tab=support')
            ->assertOk()
            ->assertSee('New Highway Corridor Open');

        // Associate raises support ticket -> Staff resolves it
        $this->actingAs($assocUser)->post('/associate/tickets', [
            'category' => 'COMMISSION',
            'subject' => 'Verify TDS PAN status',
            'message' => 'Please confirm my PAN link before monthly payout.',
        ])->assertRedirect(route('associate.dashboard', ['tab' => 'support']));

        $ticket = SupportTicket::query()->where('associate_id', $assoc->id)->firstOrFail();
        $this->actingAs($superAdmin)->patch("/admin/engagement/tickets/{$ticket->id}/reply", [
            'status' => 'RESOLVED',
            'admin_reply' => 'Your PAN is verified under 5% TDS slab.',
        ])->assertRedirect(route('admin.engagement.index', ['tab' => 'tickets']));

        $this->assertSame('RESOLVED', $ticket->fresh()->status);
        $this->actingAs($assocUser)->get('/associate/dashboard?tab=support')
            ->assertOk()
            ->assertSee('Your PAN is verified under 5% TDS slab.');
    }

    public function test_associate_my_payout_report_and_printable_brokerage_statement(): void
    {
        $this->seed(DatabaseSeeder::class);
        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $assoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();
        $otherUser = User::factory()->create(['role' => UserRole::Associate]);
        Associate::query()->create([
            'user_id' => $otherUser->id,
            'associate_code' => 'RE-9998',
            'referral_code' => 'REF9998',
            'sponsor_associate_id' => $assoc->id,
            'kyc_status' => KycStatus::Verified->value,
        ]);

        $batch = PayoutBatch::query()->create([
            'batch_code' => 'PB-TEST-2026',
            'period_start' => '2026-03-11',
            'period_end' => '2026-04-10',
            'total_gross_amount' => 700,
            'total_deductions' => 35,
            'total_payable' => 665,
            'status' => PayoutStatus::Paid->value,
        ]);

        $line = PayoutLine::query()->create([
            'payout_batch_id' => $batch->id,
            'associate_id' => $assoc->id,
            'direct_income' => 700,
            'team_income' => 0,
            'back_forward' => 0,
            'total_income' => 700,
            'tds_amount' => 35,
            'processing_charge' => 0,
            'loan_deduction' => 0,
            'payable_amount' => 665,
            'carry_forward' => 0,
            'paid_status' => 'PAID',
            'paid_at' => now(),
        ]);

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=income')
            ->assertOk()
            ->assertSee('My Payout Report')
            ->assertSee('Process Charge')
            ->assertSee('Payable Amount')
            ->assertSee('665')
            ->assertSee('Details');

        $this->actingAs($assocUser)->get(route('associate.payouts.statement', $line))
            ->assertOk()
            ->assertSee('Associate Brokerage Statement From 11-03-2026 To 10-04-2026')
            ->assertSee('BUSINESS DETAILS')
            ->assertSee('Direct Allowance')
            ->assertSee('OR Allowance')
            ->assertSee('Grand Total')
            ->assertSee('665')
            ->assertSee('PRINT');

        $this->actingAs($otherUser)->get(route('associate.payouts.statement', $line))
            ->assertForbidden();

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=business-datewise')
            ->assertOk()
            ->assertSee('Business Details (Date Wise)')
            ->assertSee('Payment Date')
            ->assertSee('Payment Mode');

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=income&from_date=2026-01-01&to_date=2026-12-31&search=PB-TEST')
            ->assertOk()
            ->assertSee('665');

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=emi-report&from_date=2026-01-01&to_date=2026-12-31&search=BK-')
            ->assertOk()
            ->assertSee('EMI Report')
            ->assertSee('Installment #')
            ->assertSee('Due Amount');

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=plot-availability')
            ->assertOk()
            ->assertSee('Plot Availability');

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=team-plots&from_date=2026-01-01&to_date=2026-12-31&search=RE-')
            ->assertOk()
            ->assertSee('My Team Plot Booking Details')
            ->assertSee('Plot Type')
            ->assertSee('Rate / Sq.ft')
            ->assertSee('Extra Price')
            ->assertSee('Price')
            ->assertSee('Total Price');

        $this->actingAs($assocUser)->get(route('associate.welcome-letter'))
            ->assertOk()
            ->assertSee('WELCOME LETTER')
            ->assertSee($assoc->associate_code)
            ->assertSee('Authorized Signatory')
            ->assertSee('PRINT');

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=profile')
            ->assertOk()
            ->assertSee('View / Edit Associate Profile')
            ->assertSee('Personal Information');

        $this->actingAs($assocUser)->put(route('associate.profile.update'), [
            'name' => 'Updated Associate Name',
            'mobile' => $assocUser->mobile,
            'email' => $assocUser->email,
            'father_husband_name' => 'Ramesh Kumar',
            'gender' => 'Male',
            'city' => 'Patna',
            'state' => 'Bihar',
            'pincode' => '800020',
            'address' => 'Plot 12, Bypass Road',
            'nominee_name' => 'Sunita Devi',
            'nominee_relation' => 'Spouse',
        ])->assertRedirect(route('associate.dashboard', ['tab' => 'profile']));

        $this->assertDatabaseHas('users', [
            'id' => $assocUser->id,
            'name' => 'Updated Associate Name',
        ]);
        $this->assertDatabaseHas('associates', [
            'id' => $assoc->id,
            'city' => 'Patna',
            'nominee_name' => 'Sunita Devi',
        ]);
    }

    public function test_legacy_opening_business_unlocks_rewards_from_selected_rank_without_commission_or_rank_upgrade(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->post(route('admin.associates.store'), [
            'sponsor_code' => 'RE-1001',
            'name' => 'Migrated Leader',
            'mobile' => '9876598765',
            'pan_number' => 'ABCDE1234F',
            'state' => 'Bihar',
            'district' => 'Patna',
            'password' => 'Password@123',
            'legacy_self_business' => 5000000,
            'legacy_group_business' => 10000000,
            'reward_starting_rank_level' => 3,
        ])->assertRedirect(route('admin.associates.index'));

        $migratedUser = User::query()->where('mobile', '9876598765')->firstOrFail();
        $migratedAssoc = Associate::query()->where('user_id', $migratedUser->id)->firstOrFail();
        $migratedAssoc->update(['kyc_status' => KycStatus::Verified]);

        // 1. Rank qualification ignores legacy opening business (stays at Rank 1 / 5%)
        $rankEval = app(RankQualificationService::class)->evaluateAssociate($migratedAssoc);
        $this->assertSame(1, $rankEval['rank_level']);
        $this->assertSame(5.0, $rankEval['rate']);

        // 2. Associate Portal shows prior company opening business in Overview & Rewards tab
        $this->actingAs($migratedUser)->get('/associate/dashboard?tab=overview')
            ->assertOk()
            ->assertSee('Prior Opening (Rewards Only)');

        $this->actingAs($migratedUser)->get('/associate/dashboard?tab=rewards')
            ->assertOk()
            ->assertSee('Rewards Start From Rank 3')
            ->assertSee('Starts at Rank 3');

        // 3. Cannot claim Rank 1 or Rank 2 rewards (below starting rank 3)
        $rank2Slab = RankSlab::query()->where('rank_level', 2)->whereNotNull('reward_name')->firstOrFail();
        $this->actingAs($migratedUser)->post("/associate/rewards/{$rank2Slab->id}/claim")
            ->assertSessionHasErrors('business_rule');

        // 4. CAN claim Rank 3 reward using legacy opening business
        $rank3Slab = RankSlab::query()->where('rank_level', 3)->whereNotNull('reward_name')->firstOrFail();
        $this->actingAs($migratedUser)->post("/associate/rewards/{$rank3Slab->id}/claim")
            ->assertRedirect(route('associate.dashboard', ['tab' => 'rewards']));

        $this->assertDatabaseHas('reward_claims', [
            'associate_id' => $migratedAssoc->id,
            'rank_slab_id' => $rank3Slab->id,
        ]);
    }
}
