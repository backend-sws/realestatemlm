<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Associate;
use App\Models\AssociateLoan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdvanceManagementFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_advance_payment_repayment_and_associate_ledger_flow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        // 1. Advance Payment page & store ₹25,000
        $this->actingAs($superAdmin)->get('/admin/advance/payment')
            ->assertOk()
            ->assertSee('Total Advance Given')
            ->assertSee('Associate Advance Payment');

        $this->actingAs($superAdmin)->post('/admin/advance/payment', [
            'associate_id' => $associate->id,
            'amount' => 25000,
            'payment_date' => '2026-12-09',
            'payment_mode' => 'BANK_TRANSFER',
            'transaction_ref' => 'UTR-ADV-101',
            'notes' => 'Festival advance',
        ])->assertRedirect(route('admin.advance.payment'));

        $loan = AssociateLoan::query()->where('associate_id', $associate->id)->firstOrFail();
        $this->assertSame(25000.0, (float) $loan->balance_amount);
        $this->assertSame('ACTIVE', $loan->status);

        // 2. Advance Repayment ₹10,000 -> reduces balance to ₹15,000
        $this->actingAs($superAdmin)->get('/admin/advance/repayment')
            ->assertOk()
            ->assertSee('Associate Advance Repayment');

        $this->actingAs($superAdmin)->post('/admin/advance/repayment', [
            'associate_id' => $associate->id,
            'amount' => 10000,
            'payment_date' => '2026-12-10',
            'payment_mode' => 'UPI',
            'transaction_ref' => 'UPI-REP-202',
        ])->assertRedirect(route('admin.advance.repayment'));

        $this->assertSame(15000.0, (float) $loan->fresh()->balance_amount);

        // 3. Associate Ledger shows Debit 25,000, Credit 10,000, Running Balance 15,000
        $this->actingAs($superAdmin)->get('/admin/advance/ledger?associate_id=RE-1001')
            ->assertOk()
            ->assertSee('Associate Ledger')
            ->assertSee('RE-1001')
            ->assertSee('25,000.00')
            ->assertSee('10,000.00')
            ->assertSee('15,000.00');
    }
}
