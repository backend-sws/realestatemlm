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
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\ExpenseHead;
use App\Models\Lead;
use App\Models\PayoutBatch;
use App\Models\Plot;
use App\Models\Project;
use App\Models\RankSlab;
use App\Models\SalePayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        CompanySettings::query()->latest('policy_version')->firstOrFail()->update([
            'live_payout_enabled' => true,
        ]);
    }

    public function test_accounts_module_closing_expenses_and_reports_work_end_to_end(): void
    {
        $admin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'status' => 'ACTIVE',
        ]);

        $rank = RankSlab::query()->orderBy('rank_level')->firstOrFail();

        $assocUser = User::factory()->create([
            'name' => 'Accounts Test Associate',
            'role' => UserRole::Associate,
            'status' => 'ACTIVE',
        ]);
        $associate = Associate::query()->create([
            'user_id' => $assocUser->id,
            'associate_code' => 'RE-ACC-1',
            'referral_code' => 'REF-ACC-1',
            'rank_slab_id' => $rank->id,
            'kyc_status' => KycStatus::Verified,
            'ifsc_code' => 'SBIN0001234',
            'bank_verified_at' => now(),
            'status' => 'ACTIVE',
            'activated_at' => now(),
        ]);

        $project = Project::query()->create([
            'name' => 'Accounts Valley',
            'project_code' => 'ACCV',
            'location' => 'Bypass Road, Patna',
            'city' => 'Patna',
            'state' => 'Bihar',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'A-101',
            'area' => 1000,
            'unit' => 'sq.ft',
            'base_price' => 1000000,
            'status' => PlotStatus::Booked,
        ]);

        $lead = Lead::query()->create([
            'name' => 'Accounts Customer',
            'customer_code' => 'CUST-ACC-1',
            'mobile' => '9876500111',
            'normalized_mobile' => '9876500111',
            'owner_associate_id' => $associate->id,
            'status' => 'BOOKED',
        ]);

        $booking = Booking::query()->create([
            'booking_number' => 'BK-ACC-001',
            'customer_lead_id' => $lead->id,
            'plot_id' => $plot->id,
            'active_plot_id' => $plot->id,
            'seller_associate_id' => $associate->id,
            'agreed_price' => 1000000,
            'discount_amount' => 0,
            'status' => PlotStatus::Booked,
        ]);

        SalePayment::query()->create([
            'booking_id' => $booking->id,
            'installment_no' => 0,
            'due_amount' => 250000,
            'receipt_number' => 'RCP-ACC-1',
            'paid_amount' => 250000,
            'payment_mode' => 'UPI',
            'bank_reference' => 'UTR999111',
            'paid_at' => now(),
        ]);

        $directLedger = CommissionLedger::query()->create([
            'booking_id' => $booking->id,
            'associate_id' => $associate->id,
            'income_type' => IncomeType::Direct,
            'upline_depth' => 0,
            'rank_level' => $rank->rank_level,
            'rank_name' => $rank->name,
            'rank_snapshot_rate' => 5.00,
            'commission_base' => 250000,
            'allocated_rate_below' => 0,
            'differential_rate' => 5.00,
            'amount' => 12500,
            'status' => CommissionStatus::Approved,
            'idempotency_key' => 'acc-test-direct-1',
        ]);

        $levelLedger = CommissionLedger::query()->create([
            'booking_id' => $booking->id,
            'associate_id' => $associate->id,
            'income_type' => IncomeType::Team,
            'upline_depth' => 1,
            'rank_level' => $rank->rank_level,
            'rank_name' => $rank->name,
            'rank_snapshot_rate' => 7.00,
            'commission_base' => 250000,
            'allocated_rate_below' => 5.00,
            'differential_rate' => 2.00,
            'amount' => 5000,
            'status' => CommissionStatus::Approved,
            'idempotency_key' => 'acc-test-level-1',
        ]);

        // 1. All 9 Accounts routes render 200
        foreach ([
            route('admin.accounts.closing-generate'),
            route('admin.accounts.closing-reverse'),
            route('admin.accounts.expense-heads'),
            route('admin.accounts.expenses.create'),
            route('admin.accounts.expense-report'),
            route('admin.accounts.direct-income-report'),
            route('admin.accounts.level-income-report'),
            route('admin.accounts.transaction-report'),
            route('admin.accounts.business-report'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        // 2. Expense Head + Expense + Expense Report + CSV
        $this->actingAs($admin)->post(route('admin.accounts.expense-heads.store'), [
            'name' => 'Office Rent',
        ])->assertRedirect(route('admin.accounts.expense-heads'));

        $head = ExpenseHead::query()->where('name', 'Office Rent')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.accounts.expenses.store'), [
            'expense_date' => now()->format('Y-m-d'),
            'expense_head_id' => $head->id,
            'amount' => 15000,
            'remark' => 'June office rent',
            'payment_mode' => 'Bank Transfer',
            'transaction_id' => 'NEFT-888',
        ])->assertRedirect(route('admin.accounts.expenses.create'));

        $this->actingAs($admin)->get(route('admin.accounts.expense-report', ['expense_head_id' => $head->id]))
            ->assertOk()
            ->assertSee('Office Rent')
            ->assertSee('15,000.00');

        $this->actingAs($admin)->get(route('admin.accounts.expense-report', ['export' => 'csv']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // 3. Generate Closing -> Direct & Level Income Reports -> Reverse Closing
        $this->actingAs($admin)->post(route('admin.accounts.closing-generate.store'), [
            'from_date' => now()->subDay()->format('Y-m-d'),
            'to_date' => now()->addDay()->format('Y-m-d'),
            'notes' => 'Test Closing',
        ])->assertRedirect(route('admin.accounts.closing-generate'));

        $batch = PayoutBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(PayoutStatus::Draft, $batch->status);
        $this->assertSame(CommissionStatus::Payable, $directLedger->fresh()->status);

        $this->actingAs($admin)->get(route('admin.accounts.direct-income-report', ['closing_id' => $batch->id]))
            ->assertOk()
            ->assertSee('12,500.00');

        $this->actingAs($admin)->get(route('admin.accounts.level-income-report', ['closing_id' => $batch->id]))
            ->assertOk()
            ->assertSee('5,000.00');

        $this->actingAs($admin)->post(route('admin.accounts.closing-reverse.store'), [
            'closing_batch_id' => $batch->id,
            'reason' => 'Correction test',
        ])->assertRedirect(route('admin.accounts.closing-reverse'));

        $this->assertSame(PayoutStatus::Cancelled, $batch->fresh()->status);
        $this->assertNull($directLedger->fresh()->payout_batch_id);
        $this->assertSame(CommissionStatus::Approved, $directLedger->fresh()->status);
        $this->assertSame(CommissionStatus::Approved, $levelLedger->fresh()->status);

        // 4. Transaction Report & Business Report
        $this->actingAs($admin)->get(route('admin.accounts.transaction-report'))
            ->assertOk()
            ->assertSee('RCP-ACC-1')
            ->assertSee('Office Rent');

        $this->actingAs($admin)->get(route('admin.accounts.business-report', ['business_type' => 'TOKEN']))
            ->assertOk()
            ->assertSee('BK-ACC-001')
            ->assertSee('250,000.00');
    }
}
