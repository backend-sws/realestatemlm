<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\Plot;
use App\Models\Project;
use App\Models\SalePayment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlexiBookingFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_flexi_booking_new_report_ledger_and_reverse_flow(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('status', 'ACTIVE')->whereNull('leadership_type')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-FLX1',
            'name' => 'Flexi Greens',
            'location' => 'Ring Road',
            'rera_status' => 'EXEMPT_VERIFIED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'F-101',
            'block_sector' => 'F',
            'area' => 1000,
            'unit' => 'SQ_FT',
            'base_price' => 1200000,
            'status' => PlotStatus::Available,
        ]);

        // 1. New Booking
        $response = $this->actingAs($superAdmin)->post(route('admin.bookings.new.store'), [
            'booking_date' => now()->toDateString(),
            'customer_name' => 'Suresh Verma',
            'mobile' => '9876543219',
            'email' => 'suresh@example.com',
            'seller_associate_id' => $associate->id,
            'project_id' => $project->id,
            'plot_id' => $plot->id,
            'plan_name' => 'Flexi Plan (30/70)',
            'rate_per_sqft' => 1200,
            'plc_charges' => 50000,
            'other_charges' => 0,
            'discount_type' => 'PERCENTAGE',
            'discount_value' => 10,
            'total_amount' => 1130000,
            'booking_amount' => 100000,
            'paid_amount' => 100000,
            'payment_mode' => 'UPI',
            'payment_date' => now()->toDateString(),
            'transaction_id' => 'UTR-TEST-001',
            'bank_name' => 'HDFC Bank',
        ]);

        $booking = Booking::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]));
        $this->assertTrue(User::query()->where('mobile', '9876543219')->where('role', UserRole::Customer->value)->exists());
        $this->assertSame(120000.0, (float) $booking->discount_amount);
        $this->assertSame(1130000.0, $booking->netPayablePrice());

        // Initial payment is PENDING Super Admin verification: receipt/report shows ₹1,00,000, but verified paid is ₹0 & no commission yet
        $firstPayment = $booking->payments()->firstOrFail();
        $this->assertSame('PENDING', $firstPayment->verification_status);
        $this->assertSame(100000.0, $booking->totalPaidAmount());
        $this->assertSame(0.0, $booking->totalVerifiedPaidAmount());
        $this->assertSame(0, $booking->commissionLedgers()->count());

        // Super Admin verifies initial payment -> verified paid becomes ₹1,00,000 and ₹8,000 commission is generated
        $this->actingAs($superAdmin)
            ->patch(route('admin.bookings.payments.verify', [$booking, $firstPayment]))
            ->assertRedirect(route('admin.bookings.index'));

        $this->assertSame(PlotStatus::PartiallyPaid, $plot->fresh()->status);
        $this->assertSame(100000.0, $booking->fresh()->totalVerifiedPaidAmount());

        // 2. Booking Ledger & Receipt
        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]))
            ->assertOk()
            ->assertSee($booking->booking_number)
            ->assertSee('UTR-TEST-001')
            ->assertSee('Suresh Verma');

        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.receipt', $booking))
            ->assertOk()
            ->assertSee($booking->booking_number)
            ->assertSee('Plot Valuation');

        // 3. Booking Report & CSV Export
        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.report', ['booking_id' => $booking->booking_number]))
            ->assertOk()
            ->assertSee($booking->booking_number)
            ->assertSee('Suresh Verma');

        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.report', ['booking_id' => $booking->booking_number, 'export' => 1]))
            ->assertOk();

        // 4. Reverse Booking blocks refunding full ₹1,00,000 because ₹8,000 commission is non-refundable
        $this->actingAs($superAdmin)
            ->post(route('admin.bookings.reverse.store'), [
                'booking_number' => $booking->booking_number,
                'refund_amount' => 100000,
                'reason' => 'Customer requested cancellation',
            ])
            ->assertSessionHasErrors('business_rule');

        // Refunding max refundable amount (₹92,000 after deducting ₹8,000 commission) succeeds
        $this->actingAs($superAdmin)
            ->post(route('admin.bookings.reverse.store'), [
                'booking_number' => $booking->booking_number,
                'refund_amount' => 92000,
                'reason' => 'Customer requested cancellation',
            ])
            ->assertRedirect(route('admin.bookings.report'));

        $this->assertNotNull($booking->fresh()->cancelled_at);
        $this->assertNull($booking->fresh()->active_plot_id);
        $this->assertSame(PlotStatus::Available, $plot->fresh()->status);
    }

    public function test_flexi_booking_supports_flat_discount_option(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('status', 'ACTIVE')->whereNull('leadership_type')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-FLX2',
            'name' => 'Flexi Heights',
            'location' => 'Main Road',
            'rera_status' => 'EXEMPT_VERIFIED',
            'status' => 'ACTIVE',
        ]);

        $plot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'F-102',
            'block_sector' => 'F',
            'area' => 1000,
            'unit' => 'SQ_FT',
            'base_price' => 1200000,
            'status' => PlotStatus::Available,
        ]);

        $this->actingAs($superAdmin)->post(route('admin.bookings.new.store'), [
            'booking_date' => now()->toDateString(),
            'customer_name' => 'Ramesh Kumar',
            'mobile' => '9876543218',
            'seller_associate_id' => $associate->id,
            'project_id' => $project->id,
            'plot_id' => $plot->id,
            'plan_name' => 'Flexi Plan (30/70)',
            'rate_per_sqft' => 1200,
            'plc_charges' => 0,
            'other_charges' => 0,
            'discount_type' => 'FLAT',
            'discount_value' => 50000,
            'total_amount' => 1150000,
            'booking_amount' => 100000,
            'paid_amount' => 100000,
            'payment_mode' => 'CASH',
            'payment_date' => now()->toDateString(),
        ])->assertRedirect();

        $booking = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame(50000.0, (float) $booking->discount_amount);
        $this->assertSame(1150000.0, $booking->netPayablePrice());

        $firstPayment = $booking->payments()->firstOrFail();
        $this->actingAs($superAdmin)
            ->patch(route('admin.bookings.payments.verify', [$booking, $firstPayment]))
            ->assertRedirect(route('admin.bookings.index'));

        // Edit Booking
        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.edit', $booking))
            ->assertOk()
            ->assertSee($booking->booking_number);

        $this->actingAs($superAdmin)
            ->put(route('admin.bookings.edit.update', $booking), [
                'booking_date' => now()->toDateString(),
                'customer_name' => 'Ramesh Kumar Updated',
                'mobile' => '9876543210',
                'email' => 'ramesh.updated@example.com',
                'seller_associate_id' => $associate->id,
                'plan_name' => 'Flexi Plan (30/70)',
                'rate_per_sqft' => 1300,
                'plc_charges' => 20000,
                'other_charges' => 0,
                'discount_type' => 'PERCENTAGE',
                'discount_value' => 10,
                'total_amount' => 1190000,
                'booking_amount' => 150000,
                'paid_amount' => 150000,
                'payment_mode' => 'UPI',
                'payment_date' => now()->toDateString(),
                'reason' => 'Corrected plot rate and customer mobile',
            ])
            ->assertRedirect(route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]));

        $booking->refresh();
        $this->assertSame(130000.0, (float) $booking->discount_amount);
        $this->assertSame(1190000.0, $booking->netPayablePrice());
        $this->assertSame(150000.0, $booking->totalPaidAmount());
        $this->assertSame('Ramesh Kumar Updated', $booking->lead?->name);
        $this->assertTrue(CommissionLedger::query()->where('booking_id', $booking->id)->where('status', '!=', 'REVERSED')->exists());

        // Registry + Pay records as PENDING until Super Admin verifies
        $financeAdmin = User::query()->where('email', 'finance@realestatemlm.test')->firstOrFail();
        $this->actingAs($financeAdmin)->post(route('admin.bookings.payments.store', $booking), [
            'paid_amount' => 100000,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_name' => 'HDFC Bank — Main A/C',
            'bank_reference' => 'UTR-PEND-001',
            'paid_at' => now()->toDateString(),
        ])->assertRedirect(route('admin.bookings.index'));

        $pendingPayment = SalePayment::query()->where('booking_id', $booking->id)->latest('id')->firstOrFail();
        $this->assertSame('PENDING', $pendingPayment->verification_status);
        $this->assertSame('HDFC Bank — Main A/C', $pendingPayment->bank_name);
        $this->assertSame(250000.0, $booking->fresh()->totalPaidAmount());
        $this->assertSame(150000.0, $booking->fresh()->totalVerifiedPaidAmount());

        // Non-SuperAdmin cannot verify payment
        $this->actingAs($financeAdmin)
            ->patch(route('admin.bookings.payments.verify', [$booking, $pendingPayment]))
            ->assertForbidden();

        // SuperAdmin verifies payment -> marks VERIFIED & updates paid total
        $this->actingAs($superAdmin)
            ->patch(route('admin.bookings.payments.verify', [$booking, $pendingPayment]))
            ->assertRedirect(route('admin.bookings.index'));

        $this->assertSame('VERIFIED', $pendingPayment->fresh()->verification_status);
        $this->assertSame(250000.0, $booking->fresh()->totalPaidAmount());
    }
}
