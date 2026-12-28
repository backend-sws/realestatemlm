<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\CompanySettings;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteBrandingSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_update_brand_name_logo_favicon_and_contact_details(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();
        $salesAdmin = User::query()->where('email', 'sales@realestatemlm.test')->firstOrFail();
        $assocUser = User::query()->where('email', 'associate@realestatemlm.test')->firstOrFail();
        $customerUser = User::query()->where('email', 'customer@realestatemlm.test')->firstOrFail();

        $this->actingAs($superAdmin)->get('/admin/landing-cms?tab=branding')
            ->assertOk()
            ->assertSee('Website Brand Name, Logo, Favicon');

        $logo = UploadedFile::fake()->image('company-logo.png', 240, 80);
        $favicon = UploadedFile::fake()->image('site-favicon.png', 64, 64);

        // Non-SuperAdmin blocked
        $this->actingAs($salesAdmin)->put('/admin/landing-cms/branding', [
            'company_name' => 'Unauthorized Name',
        ])->assertStatus(403);

        $this->actingAs($superAdmin)->put('/admin/landing-cms/branding', [
            'company_name' => 'Aurelia Landcraft',
            'brand_tagline' => 'Verified Townships & Estates',
            'support_phone' => '+91 98111 22334',
            'support_email' => 'care@aurelialandcraft.in',
            'office_address' => '101 Ring Road Plaza, Patna',
            'advisory_hours' => 'Mon–Sun, 9:30 AM – 7:00 PM',
            'social_links' => [
                'facebook' => 'https://facebook.com/aurelialandcraft',
                'instagram' => 'instagram.com/aurelialandcraft',
                'youtube' => 'https://youtube.com/@aurelialandcraft',
                'whatsapp' => 'https://wa.me/919811122334',
                'linkedin' => '',
                'twitter' => '',
            ],
            'logo_file' => $logo,
            'favicon_file' => $favicon,
        ])->assertRedirect(route('admin.landing-cms.index', ['tab' => 'branding']));

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $this->assertSame('Aurelia Landcraft', $settings->company_name);
        $this->assertSame('+91 98111 22334', $settings->support_phone);
        $this->assertSame([
            'facebook' => 'https://facebook.com/aurelialandcraft',
            'instagram' => 'https://instagram.com/aurelialandcraft',
            'youtube' => 'https://youtube.com/@aurelialandcraft',
            'whatsapp' => 'https://wa.me/919811122334',
        ], $settings->social_links);
        $this->assertNotNull($settings->logo_path);
        $this->assertNotNull($settings->favicon_path);
        Storage::disk('local')->assertExists($settings->logo_path);
        Storage::disk('local')->assertExists($settings->favicon_path);

        // Asset endpoints serve both uploaded files
        $this->get('/brand-asset/logo')->assertOk();
        $this->get('/brand-asset/favicon')->assertOk();

        // Reflected on public website, admin dashboard, associate portal, and customer portal
        $this->get('/')
            ->assertOk()
            ->assertSee('Aurelia Landcraft')
            ->assertSee('Verified Townships &amp; Estates', false)
            ->assertSee('+91 98111 22334')
            ->assertSee('care@aurelialandcraft.in')
            ->assertSee('101 Ring Road Plaza, Patna')
            ->assertSee('https://facebook.com/aurelialandcraft')
            ->assertSee('https://instagram.com/aurelialandcraft')
            ->assertSee('https://youtube.com/@aurelialandcraft')
            ->assertSee('https://wa.me/919811122334')
            ->assertSee('aria-label="Facebook"', false)
            ->assertDontSee('aria-label="LinkedIn"', false)
            ->assertSee('/brand-asset/logo')
            ->assertSee('/brand-asset/favicon');

        $this->actingAs($assocUser)->get('/associate/dashboard')
            ->assertOk()
            ->assertSee('Aurelia Landcraft')
            ->assertSee('/brand-asset/logo')
            ->assertSee('/brand-asset/favicon');

        $this->actingAs($customerUser)->get('/customer/dashboard')
            ->assertOk()
            ->assertSee('Aurelia Landcraft')
            ->assertSee('/brand-asset/logo')
            ->assertSee('/brand-asset/favicon');
    }
}
