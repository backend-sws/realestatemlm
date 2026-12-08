<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CustomerManagementFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_customer_management_add_report_profile_and_login_report(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        // 1. Add Customer form & store
        $this->actingAs($superAdmin)->get(route('admin.customers.create'))
            ->assertOk()
            ->assertSee('Add Customer')
            ->assertSee('Nominee Details');

        $response = $this->actingAs($superAdmin)->post(route('admin.customers.store'), [
            'sponsor_code' => 'SPON-ROOT',
            'name' => 'Ramesh Singh',
            'mobile' => '9876509876',
            'father_husband_name' => 'Hari Singh',
            'email' => 'ramesh.customer@example.com',
            'gender' => 'Male',
            'address' => 'Gomti Nagar Extension',
            'country' => 'India',
            'state' => 'Uttar Pradesh',
            'city' => 'Lucknow',
            'landmark' => 'Near Ekana Stadium',
            'pan_number' => 'ABCDE1234F',
            'pincode' => '226010',
            'date_of_birth' => '1988-08-15',
            'nominee_name' => 'Kavita Singh',
            'nominee_relation' => 'Spouse',
            'profile_photo' => UploadedFile::fake()->image('customer.jpg'),
            'password' => 'Secret1234',
        ]);

        $customer = User::query()->where('email', 'ramesh.customer@example.com')->firstOrFail();
        $this->assertSame(UserRole::Customer, $customer->role);
        $this->assertSame('Hari Singh', $customer->father_husband_name);
        $this->assertSame('Kavita Singh', $customer->nominee_name);
        $this->assertNotNull($customer->profile_photo_path);

        $response->assertRedirect(route('admin.customers.show', $customer));

        // 2. Complete Customer Profile
        $this->actingAs($superAdmin)->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Ramesh Singh')
            ->assertSee('Hari Singh')
            ->assertSee('Kavita Singh')
            ->assertSee('Plot Bookings');

        // 3. Customer Report & CSV Export
        $this->actingAs($superAdmin)->get(route('admin.customers.index', ['search' => 'Ramesh']))
            ->assertOk()
            ->assertSee('Ramesh Singh');

        $this->actingAs($superAdmin)->get(route('admin.customers.index', ['export' => 1]))
            ->assertOk();

        // 4. Customer Login Report & Status Toggle
        $this->actingAs($superAdmin)->get(route('admin.customers.login-report'))
            ->assertOk()
            ->assertSee('ramesh.customer@example.com');

        $this->actingAs($superAdmin)->patch(route('admin.customers.toggle-status', $customer))
            ->assertRedirect();

        $this->assertSame('INACTIVE', $customer->fresh()->status);
    }
}
