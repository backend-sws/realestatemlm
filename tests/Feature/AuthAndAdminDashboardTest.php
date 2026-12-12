<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoWorkspaceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_a01_associate_registration_with_valid_sponsor_creates_codes_and_zero_joining_bonus(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post('/register', [
            'name' => 'Rohan Kumar',
            'mobile' => '+91 9876543210',
            'email' => 'rohan@example.com',
            'sponsor_code' => 'SPON-ROOT',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'agreement_accepted' => '1',
        ]);

        $response->assertRedirect(route('associate.dashboard'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'rohan@example.com')->firstOrFail();
        $this->assertSame(UserRole::Associate, $user->role);
        $this->assertSame('9876543210', $user->mobile);

        $associate = Associate::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertStringStartsWith('RE-', $associate->associate_code);
        $this->assertStringStartsWith('SPON-', $associate->referral_code);
        $this->assertNotNull($associate->sponsor_id);

        $audit = AuditLog::query()
            ->where('action', 'ASSOCIATE_REGISTERED')
            ->where('entity_id', (string) $associate->id)
            ->firstOrFail();

        $this->assertSame(0, $audit->after_state['joining_commission'] ?? null);
    }

    public function test_a02_associate_registration_rejects_unknown_sponsor(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Amit Verma',
            'mobile' => '9876543211',
            'email' => 'amit@example.com',
            'sponsor_code' => 'UNKNOWN-999',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
            'agreement_accepted' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('business_rule');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'amit@example.com']);
    }

    public function test_super_admin_dashboard_shows_projects_sales_finance_and_governance_modules(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Super Admin Dashboard');
        $response->assertSee('Total Plots');
        $response->assertSee('Revenue Collected');
        $response->assertSee('Net Company Profit');
        $response->assertSee('Total Commission');
        $response->assertSee('Associates');
        $response->assertSee('Customer Buyers');
        $response->assertSee('CRM Leads &amp; Visits', false);
        $response->assertSee('Pending Booking Payments');
        $response->assertSee('Pending Payout Associates');
        $response->assertSee('6-Month Revenue, Net Profit &amp; Commission Trend', false);
        $response->assertSee('Plot Inventory Chart');
        $response->assertDontSee('Owner Configuration Checklist');
        $response->assertDontSee('Recent Activity');
    }

    public function test_project_manager_sees_projects_module_but_not_finance_or_owner_settings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $projectManager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();

        $response = $this->actingAs($projectManager)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Total Plots');
        $response->assertSee('Plot Inventory Chart');
        $response->assertDontSee('Owner Configuration Checklist');
        $response->assertDontSee('Total Commission');
        $response->assertDontSee('Net Company Profit');
    }

    public function test_associate_is_blocked_from_admin_dashboard_with_403(): void
    {
        $this->seed(DatabaseSeeder::class);

        $associateUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();

        $response = $this->actingAs($associateUser)->get('/admin/dashboard');

        $response->assertStatus(403);
    }

    public function test_super_admin_dashboard_renders_recent_bookings_with_valid_search_links(): void
    {
        $this->seed(DemoWorkspaceSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $booking = Booking::query()->latest('id')->firstOrFail();

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee($booking->booking_number);
        $response->assertSee(route('admin.bookings.index', ['search' => $booking->booking_number]), false);
    }
}
