<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementAndImpersonationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_list_create_view_profile_and_update_users(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();

        // Sales Admin cannot access Super Admin Users directory
        $this->actingAs($salesAdmin)->get('/admin/users')->assertStatus(403);

        // Super Admin lists all users including Staff, Associate & Customer
        $list = $this->actingAs($superAdmin)->get('/admin/users');
        $list->assertStatus(200);
        $list->assertSee('superadmin@realestatemlm.test');
        $list->assertSee('associate@realestatemlm.test');
        $list->assertSee('customer@realestatemlm.test');

        // Create a new Finance Admin user
        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Riya Kapoor',
            'mobile' => '9876501234',
            'email' => 'riya.finance@realestatemlm.test',
            'role' => UserRole::FinanceAdmin->value,
            'password' => 'Secret1234',
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'riya.finance@realestatemlm.test')->firstOrFail();

        // View user profile & update status/name
        $this->actingAs($superAdmin)
            ->get("/admin/users/{$created->id}")
            ->assertStatus(200)
            ->assertSee('User Profile: Riya Kapoor');

        $this->actingAs($superAdmin)->put("/admin/users/{$created->id}", [
            'name' => 'Riya Kapoor Updated',
            'mobile' => '9876501234',
            'email' => 'riya.finance@realestatemlm.test',
            'role' => UserRole::Auditor->value,
            'status' => 'INACTIVE',
            'reason' => 'Moved to read-only audit review',
        ])->assertRedirect(route('admin.users.show', $created));

        $fresh = $created->fresh();
        $this->assertSame('Riya Kapoor Updated', $fresh->name);
        $this->assertSame(UserRole::Auditor, $fresh->role);
        $this->assertSame('INACTIVE', $fresh->status);

        // Inactive user cannot be impersonated
        $this->actingAs($superAdmin)
            ->from("/admin/users/{$created->id}")
            ->post("/admin/users/{$created->id}/impersonate")
            ->assertSessionHasErrors('business_rule');
    }

    public function test_super_admin_can_impersonate_associate_customer_and_staff_and_exit_cleanly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $associateUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $customerUser = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();
        $salesUser = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();

        // Non-super-admin cannot stop impersonation when none is active
        $this->actingAs($salesUser)->post('/impersonation/stop')->assertStatus(403);

        // 1. Impersonate Associate -> redirects to Associate Portal with banner
        $this->actingAs($superAdmin)
            ->post("/admin/users/{$associateUser->id}/impersonate")
            ->assertRedirect(route('associate.dashboard'));

        $this->assertAuthenticatedAs($associateUser);
        $this->get('/associate/dashboard')
            ->assertStatus(200)
            ->assertSee('Impersonation Mode:')
            ->assertSee('Exit Impersonation');

        // Exit impersonation -> restores Super Admin
        $this->post('/impersonation/stop')->assertRedirect(route('admin.users.index'));
        $this->assertAuthenticatedAs($superAdmin);

        // 2. Impersonate Customer -> redirects to Customer Portal with banner
        $this->post("/admin/users/{$customerUser->id}/impersonate")
            ->assertRedirect(route('customer.dashboard'));

        $this->assertAuthenticatedAs($customerUser);
        $this->get('/customer/dashboard')
            ->assertStatus(200)
            ->assertSee('Impersonation Mode:')
            ->assertSee('Exit Impersonation');

        $this->post('/impersonation/stop')->assertRedirect(route('admin.users.index'));
        $this->assertAuthenticatedAs($superAdmin);

        // 3. Impersonate Sales Admin -> redirects to Admin Panel with banner
        $this->post("/admin/users/{$salesUser->id}/impersonate")
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($salesUser);
        $this->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('Impersonation Mode:');

        $this->post('/impersonation/stop')->assertRedirect(route('admin.users.index'));
        $this->assertAuthenticatedAs($superAdmin);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'IMPERSONATION_STARTED',
            'entity_id' => $associateUser->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'IMPERSONATION_STOPPED',
            'entity_id' => $salesUser->id,
        ]);
    }
}
