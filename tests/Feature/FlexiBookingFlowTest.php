<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\Plot;
use App\Models\Project;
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
        $associate = Associate::query()->where('status', 'ACTIVE')->firstOrFail();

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
            'plc_charges' => 0,
            'other_charges' => 0,
            'total_amount' => 1200000,
            'booking_amount' => 100000,
            'paid_amount' => 100000,
            'payment_mode' => 'UPI',
            'transaction_id' => 'UTR-TEST-001',
            'bank_name' => 'HDFC Bank',
        ]);

        $booking = Booking::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]));
        $this->assertSame(PlotStatus::PartiallyPaid, $plot->fresh()->status);

        // 2. Booking Ledger
        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]))
            ->assertOk()
            ->assertSee($booking->booking_number)
            ->assertSee('UTR-TEST-001')
            ->assertSee('Suresh Verma');

        // 3. Booking Report & CSV Export
        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.report', ['booking_id' => $booking->booking_number]))
            ->assertOk()
            ->assertSee($booking->booking_number)
            ->assertSee('Suresh Verma');

        $this->actingAs($superAdmin)
            ->get(route('admin.bookings.report', ['booking_id' => $booking->booking_number, 'export' => 1]))
            ->assertOk();

        // 4. Reverse Booking releases plot lock
        $this->actingAs($superAdmin)
            ->post(route('admin.bookings.reverse.store'), [
                'booking_number' => $booking->booking_number,
                'refund_amount' => 100000,
                'reason' => 'Customer requested cancellation',
            ])
            ->assertRedirect(route('admin.bookings.report'));

        $this->assertNotNull($booking->fresh()->cancelled_at);
        $this->assertNull($booking->fresh()->active_plot_id);
        $this->assertSame(PlotStatus::Available, $plot->fresh()->status);
    }
}
