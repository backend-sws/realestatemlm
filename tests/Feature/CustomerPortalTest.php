<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\SalePayment;
use App\Models\SupportTicket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_login_and_role_isolation(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/customer/register')->assertStatus(200)->assertSee('Create Customer Account');

        $register = $this->post('/customer/register', [
            'name' => 'Amit Verma',
            'mobile' => '9812345678',
            'email' => 'amit.buyer@example.com',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ]);

        $register->assertRedirect(route('customer.dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'amit.buyer@example.com',
            'role' => UserRole::Customer->value,
        ]);

        // Customer cannot access Admin or Associate portals
        $this->get('/admin/dashboard')->assertStatus(403);
        $this->get('/associate/dashboard')->assertStatus(403);

        // Logout & Login redirects back to customer.dashboard
        $this->post('/logout')->assertRedirect(route('landing'));

        $this->post('/login', [
            'email' => 'amit.buyer@example.com',
            'password' => 'Secret1234',
        ])->assertRedirect(route('customer.dashboard'));
    }

    public function test_customer_views_plot_bookings_invoices_and_available_plots_for_sale(): void
    {
        $this->seed(DatabaseSeeder::class);

        $customer = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();
        $associate = Associate::query()->where('associate_code', 'RE-1001')->firstOrFail();

        $project = Project::query()->create([
            'project_code' => 'PRJ-CUST',
            'name' => 'Emerald Enclave',
            'location' => 'North Ring Road',
            'rera_number' => 'BRERAP00123-4',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
        ]);

        $boughtPlot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'C-101',
            'area' => 1500,
            'unit' => 'sq.ft',
            'width_ft' => 30,
            'length_ft' => 50,
            'facing' => 'East',
            'base_price' => 2500000,
            'status' => PlotStatus::Booked,
        ]);

        $availablePlot = Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'C-102',
            'area' => 1200,
            'unit' => 'sq.ft',
            'facing' => 'North',
            'is_corner' => true,
            'base_price' => 2100000,
            'status' => PlotStatus::Available,
        ]);

        // Subdivided parent plot should NOT appear in plots for sale
        Plot::query()->create([
            'project_id' => $project->id,
            'plot_number' => 'MOTHER-1',
            'area' => 5000,
            'unit' => 'sq.ft',
            'base_price' => 8000000,
            'status' => PlotStatus::Available,
            'is_subdivided_parent' => true,
        ]);

        $customerLead = Lead::query()->create([
            'name' => $customer->name,
            'mobile' => $customer->mobile,
            'normalized_mobile' => $customer->mobile,
            'email' => $customer->email,
            'normalized_email' => $customer->email,
            'source' => 'DIRECT',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $salesAdmin->id,
        ]);

        $booking = Booking::query()->create([
            'booking_number' => 'BK-CUST-101',
            'customer_lead_id' => $customerLead->id,
            'plot_id' => $boughtPlot->id,
            'active_plot_id' => $boughtPlot->id,
            'seller_associate_id' => $associate->id,
            'agreed_price' => 2500000,
            'discount_amount' => 100000,
            'token_amount' => 500000,
            'registry_status' => 'PENDING',
            'status' => PlotStatus::Booked,
        ]);

        SalePayment::query()->create([
            'booking_id' => $booking->id,
            'installment_no' => 1,
            'due_amount' => 500000,
            'paid_amount' => 500000,
            'payment_mode' => 'BANK_TRANSFER',
            'bank_reference' => 'UTR-CUST-01',
            'receipt_number' => 'RCPT-CUST-01',
            'paid_at' => now(),
            'verified_by' => $salesAdmin->id,
        ]);

        // Create another buyer's booking to test invoice authorization isolation
        $otherLead = Lead::query()->create([
            'name' => 'Other Buyer',
            'mobile' => '9999988888',
            'normalized_mobile' => '9999988888',
            'source' => 'DIRECT',
            'status' => 'CONVERTED',
            'consent_given' => true,
            'consent_at' => now(),
            'created_by' => $salesAdmin->id,
        ]);

        $otherBooking = Booking::query()->create([
            'booking_number' => 'BK-OTHER-999',
            'customer_lead_id' => $otherLead->id,
            'plot_id' => $availablePlot->id,
            'seller_associate_id' => $associate->id,
            'agreed_price' => 2100000,
            'discount_amount' => 0,
            'token_amount' => 100000,
            'registry_status' => 'PENDING',
            'status' => PlotStatus::Booked,
        ]);

        // 1. Bookings tab shows purchased plot price, paid, balance & receipt
        $bookingsView = $this->actingAs($customer)->get('/customer/dashboard?tab=bookings');
        $bookingsView->assertStatus(200);
        $bookingsView->assertSee('BK-CUST-101');
        $bookingsView->assertSee('Emerald Enclave');
        $bookingsView->assertSee('C-101');
        $bookingsView->assertSee('2,400,000.00');
        $bookingsView->assertSee('500,000.00');
        $bookingsView->assertSee('1,900,000.00');
        $bookingsView->assertSee('RCPT-CUST-01');
        $bookingsView->assertDontSee('BK-OTHER-999');

        // 2. Customer can open own printable invoice, blocked from other buyer's invoice
        $invoiceView = $this->actingAs($customer)->get("/customer/bookings/{$booking->id}/invoice");
        $invoiceView->assertStatus(200);
        $invoiceView->assertSee('INV-BK-CUST-101');
        $invoiceView->assertSee('Emerald Enclave');
        $invoiceView->assertSee('UTR-CUST-01');

        $this->actingAs($customer)
            ->get("/customer/bookings/{$otherBooking->id}/invoice")
            ->assertStatus(403);

        // 3. Plots for Sale tab shows available plots & allows callback request
        $plotsView = $this->actingAs($customer)->get('/customer/dashboard?tab=plots');
        $plotsView->assertStatus(200);
        $plotsView->assertSee('C-102');
        $plotsView->assertSee('2,100,000');
        $plotsView->assertDontSee('MOTHER-1');

        $this->actingAs($customer)->post("/customer/plots/{$availablePlot->id}/inquire", [
            'notes' => 'Interested in visiting this corner plot',
        ])->assertRedirect(route('customer.dashboard', ['tab' => 'plots']));

        $this->assertDatabaseHas('landing_inquiries', [
            'normalized_mobile' => $customer->mobile,
            'inquiry_type' => 'PLOT_CALLBACK',
        ]);
    }

    public function test_customer_can_edit_profile_upload_photo_and_use_helpdesk_support(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $customer = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        // 1. Profile & Photo tab renders
        $this->actingAs($customer)->get('/customer/dashboard?tab=profile')
            ->assertOk()
            ->assertSee('My Profile &amp; Account Details', false)
            ->assertSee('Save Profile Changes');

        // 2. Customer updates profile details, photo, and password
        $photo = UploadedFile::fake()->image('buyer-avatar.jpg', 300, 300);

        $this->actingAs($customer)->put('/customer/profile', [
            'name' => 'Priya Sharma Buyer',
            'mobile' => '9876501234',
            'email' => 'priya.updated@test.in',
            'city' => 'Patna',
            'address' => 'Kankarbagh Main Road',
            'profile_photo' => $photo,
            'current_password' => 'Password@123',
            'new_password' => 'NewBuyerPass123',
            'new_password_confirmation' => 'NewBuyerPass123',
        ])->assertRedirect(route('customer.dashboard', ['tab' => 'profile']));

        $freshCustomer = $customer->fresh();
        $this->assertSame('Priya Sharma Buyer', $freshCustomer->name);
        $this->assertSame('9876501234', $freshCustomer->mobile);
        $this->assertSame('Patna', $freshCustomer->city);
        $this->assertNotNull($freshCustomer->profile_photo_path);
        $this->assertTrue(Hash::check('NewBuyerPass123', $freshCustomer->password));

        $this->actingAs($freshCustomer)->get(route('profile.photo', $freshCustomer))->assertOk();

        // 3. Helpdesk & Support tab + ticket creation + Admin reply flow
        $this->actingAs($freshCustomer)->get('/customer/dashboard?tab=support')
            ->assertOk()
            ->assertSee('Raise a Helpdesk Request');

        $this->actingAs($freshCustomer)->post('/customer/tickets', [
            'category' => 'RECEIPT' === 'RECEIPT' ? 'PAYMENT' : 'GENERAL',
            'subject' => 'Installment Receipt Missing Stamp',
            'message' => 'Please share updated stamped payment receipt for booking.',
        ])->assertRedirect(route('customer.dashboard', ['tab' => 'support']));

        $ticket = SupportTicket::query()->where('user_id', $freshCustomer->id)->firstOrFail();
        $this->assertNull($ticket->associate_id);

        // Staff sees customer badge in Engagement Support Desk and replies
        $this->actingAs($superAdmin)->get('/admin/engagement?tab=tickets')
            ->assertOk()
            ->assertSee($ticket->ticket_number)
            ->assertSee('Customer')
            ->assertSee('Installment Receipt Missing Stamp');

        $this->actingAs($superAdmin)->patch("/admin/engagement/tickets/{$ticket->id}/reply", [
            'status' => 'RESOLVED',
            'admin_reply' => 'Stamped PDF receipt has been uploaded to your booking.',
        ])->assertRedirect(route('admin.engagement.index', ['tab' => 'tickets']));

        // Customer sees resolved status & team reply in portal
        $this->actingAs($freshCustomer)->get('/customer/dashboard?tab=support')
            ->assertOk()
            ->assertSee('RESOLVED')
            ->assertSee('Stamped PDF receipt has been uploaded to your booking.');
    }
}
