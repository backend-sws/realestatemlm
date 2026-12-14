<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\AdminInactivityTimeout;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInactivityTimeoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_stays_logged_in_within_idle_window_and_is_auto_logged_out_after_10_minutes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        // Active request within timeout keeps session alive
        $this->actingAs($superAdmin)
            ->withSession([AdminInactivityTimeout::SESSION_KEY => time() - 120])
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($superAdmin);

        // Request after 10+ minutes of inactivity logs admin out and redirects to login
        $this->actingAs($superAdmin)
            ->withSession([AdminInactivityTimeout::SESSION_KEY => time() - 605])
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
    }

    public function test_associate_portal_is_not_affected_by_admin_idle_timeout(): void
    {
        $this->seed(DatabaseSeeder::class);
        $associateUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();

        $this->actingAs($associateUser)
            ->withSession([AdminInactivityTimeout::SESSION_KEY => time() - 3600])
            ->get(route('associate.dashboard'))
            ->assertOk();

        $this->assertAuthenticatedAs($associateUser);
    }
}
