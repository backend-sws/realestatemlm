<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\UserPermissionOverride;
use App\Services\PermissionService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        PermissionService::clearCache();
    }

    public function test_super_admin_can_manage_role_permissions_buttons_and_user_overrides(): void
    {
        $superAdmin = User::factory()->create([
            'role' => UserRole::SuperAdmin,
            'status' => 'ACTIVE',
        ]);
        $financeAdmin = User::factory()->create([
            'role' => UserRole::FinanceAdmin,
            'status' => 'ACTIVE',
        ]);
        $salesAdmin = User::factory()->create([
            'role' => UserRole::SalesAdmin,
            'status' => 'ACTIVE',
        ]);

        // Non-SuperAdmin blocked
        $this->actingAs($salesAdmin)
            ->get(route('admin.roles-permissions.index'))
            ->assertForbidden();

        // SuperAdmin views Matrix UI (staff roles only — Associate & Customer excluded)
        $this->actingAs($superAdmin)
            ->get(route('admin.roles-permissions.index', ['role' => UserRole::FinanceAdmin->value]))
            ->assertOk()
            ->assertSee('Module-Wise Granular Permissions')
            ->assertSee('Associate KYC Report')
            ->assertSee('Special High-Risk Actions')
            ->assertDontSee('Customer (Buyer)');

        // FinanceAdmin initially has Accounts access
        $this->actingAs($financeAdmin)
            ->get(route('admin.accounts.expense-heads'))
            ->assertOk();

        // SuperAdmin revokes module.accounts and btn.export from FinanceAdmin
        $this->actingAs($superAdmin)->put(route('admin.roles-permissions.update'), [
            'role' => UserRole::FinanceAdmin->value,
            'permissions' => ['module.associates', 'module.advance', 'btn.create'],
        ])->assertRedirect(route('admin.roles-permissions.index', ['role' => UserRole::FinanceAdmin->value]));

        $this->assertFalse($financeAdmin->canAccess('module.accounts'));
        $this->assertFalse($financeAdmin->canAccess('btn.export'));
        $this->assertTrue($financeAdmin->canAccess('module.advance'));

        // FinanceAdmin now gets 403 on Accounts route
        $this->actingAs($financeAdmin)
            ->get(route('admin.accounts.expense-heads'))
            ->assertForbidden();

        // Dashboard reflects disabled button permissions on body attribute & hides Accounts
        $this->actingAs($financeAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('btn.export')
            ->assertDontSee('Generate Closing');

        // Per-User Override grants module.accounts back to this specific FinanceAdmin user
        $this->actingAs($superAdmin)->put(route('admin.roles-permissions.user-override'), [
            'role' => UserRole::FinanceAdmin->value,
            'user_id' => $financeAdmin->id,
            'permission_key' => 'module.accounts',
            'allowed' => '1',
        ])->assertRedirect();

        $this->assertTrue($financeAdmin->canAccess('module.accounts'));
        $this->actingAs($financeAdmin)
            ->get(route('admin.accounts.expense-heads'))
            ->assertOk();

        // Remove override
        $override = UserPermissionOverride::query()->where('user_id', $financeAdmin->id)->firstOrFail();
        $this->actingAs($superAdmin)
            ->delete(route('admin.roles-permissions.user-override.destroy', $override))
            ->assertRedirect();
        $this->assertFalse($financeAdmin->canAccess('module.accounts'));

        // Reset FinanceAdmin to defaults
        $this->actingAs($superAdmin)->post(route('admin.roles-permissions.reset'), [
            'role' => UserRole::FinanceAdmin->value,
        ])->assertRedirect();
        $this->assertTrue($financeAdmin->canAccess('module.accounts'));
        $this->assertTrue($financeAdmin->canAccess('btn.export'));

        // ProjectManager can be granted Booking, Associate, Customer, Plot + Change Password dynamically
        $projectManager = User::factory()->create([
            'role' => UserRole::ProjectManager,
            'status' => 'ACTIVE',
        ]);
        $this->actingAs($projectManager)->get(route('admin.bookings.new'))->assertForbidden();
        $this->actingAs($projectManager)->get(route('admin.change-password'))->assertOk();

        $this->actingAs($superAdmin)->put(route('admin.roles-permissions.update'), [
            'role' => UserRole::ProjectManager->value,
            'permissions' => [
                'module.plots',
                'module.bookings',
                'module.bookings.create',
                'module.associates',
                'module.associates.create',
                'module.customers',
                'sub.bookings.new',
                'sub.bookings.new.create',
                'sub.bookings.registry',
                'sub.associates.add',
                'sub.associates.add.create',
                'sub.associates.report',
                'sub.customers.report',
                'btn.create',
                'btn.edit',
                'btn.export',
            ],
        ])->assertRedirect();

        $this->actingAs($projectManager)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Plot Management')
            ->assertSee('Booking')
            ->assertSee('Associate Management')
            ->assertSee('Customer Management')
            ->assertDontSee('Associate KYC Report');
        $this->actingAs($projectManager)->get(route('admin.bookings.new'))->assertOk();
        $this->actingAs($projectManager)->get(route('admin.bookings.index'))->assertOk();
        $this->actingAs($projectManager)->get(route('admin.associates.create'))->assertOk();
        $this->actingAs($projectManager)->get(route('admin.associates.index'))->assertOk();
        $this->actingAs($projectManager)->get(route('admin.associates.kyc-report'))->assertForbidden();
        $this->actingAs($projectManager)->get(route('admin.customers.index'))->assertOk();
    }

    public function test_granting_associate_submenu_without_parent_checkbox_still_enables_module_and_sidebar(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $projectManager = User::query()->where('email', 'projects@realestatemlm.test')->firstOrFail();

        // Grant only sub.associates.report without ticking module.associates directly
        $this->actingAs($superAdmin)->put(route('admin.roles-permissions.update'), [
            'role' => UserRole::ProjectManager->value,
            'permissions' => [
                'sub.associates.report',
            ],
        ])->assertRedirect();

        $this->actingAs($projectManager)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Associate Management')
            ->assertSee('Associate Report');

        $this->actingAs($projectManager)->get(route('admin.associates.index'))->assertOk();
    }
}
