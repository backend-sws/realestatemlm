<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\KycStatus;
use App\Enums\PayoutStatus;
use App\Enums\UserRole;
use App\Models\Announcement;
use App\Models\Associate;
use App\Models\Lead;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseFiveAssociatePortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_associate_portal_supports_all_direct_tabs_and_lead_submission(): void
    {
        $this->seed(DatabaseSeeder::class);
        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $rootAssoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();

        foreach (['overview', 'profile', 'leads', 'income', 'kyc', 'support', 'plots', 'plot-availability', 'my-plots', 'business-datewise', 'emi-report'] as $tab) {
            $this->actingAs($assocUser)->get("/associate/dashboard?tab={$tab}")->assertOk();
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

    public function test_announcements_and_support_ticket_lifecycle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $assoc = Associate::query()->where('user_id', $assocUser->id)->firstOrFail();
        $assoc->update(['kyc_status' => KycStatus::Verified, 'status' => 'ACTIVE']);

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

        $this->actingAs($assocUser)->get('/associate/dashboard?tab=my-plots&from_date=2026-01-01&to_date=2026-12-31&search=BK-')
            ->assertOk()
            ->assertSee('My Plot Booking Details')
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
}
