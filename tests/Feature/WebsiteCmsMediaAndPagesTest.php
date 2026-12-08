<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\LandingContent;
use App\Models\LandingMediaItem;
use App\Models\Project;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WebsiteCmsMediaAndPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_update_all_public_page_sections_photos_and_gallery(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');

        $superAdmin = User::query()->where('email', 'superadmin@realestatemlm.test')->firstOrFail();

        // Visiting separate tabs shows cleanly separated Gallery, FAQs, Reviews, and Showcase sections
        $this->actingAs($superAdmin)->get('/admin/landing-cms?tab=gallery')
            ->assertOk()
            ->assertSee('Website Photo Gallery')
            ->assertSee('+ Upload Gallery Photo')
            ->assertDontSee('Frequently Asked Questions — FAQs');

        $this->actingAs($superAdmin)->get('/admin/landing-cms?tab=faqs')
            ->assertOk()
            ->assertSee('Frequently Asked Questions — FAQs')
            ->assertSee('+ Add New FAQ')
            ->assertDontSee('Website Photo Gallery');

        $this->actingAs($superAdmin)->get('/admin/landing-cms?tab=testimonials')
            ->assertOk()
            ->assertSee('Client Reviews &amp; Testimonials', false)
            ->assertSee('+ Add Client Review');

        // Visiting content tab shows About Us, Welcome, Projects, Gallery, FAQ, Contact sections
        $this->actingAs($superAdmin)->get('/admin/landing-cms?tab=content')
            ->assertOk()
            ->assertSee('Home Hero Banner &amp; Photo', false)
            ->assertSee('About Us Page (/about)');

        // Update About Us page text + upload new photo
        $aboutSection = LandingContent::query()->where('section_key', 'about_page')->firstOrFail();
        $aboutPhoto = UploadedFile::fake()->image('about-township.jpg', 900, 600);

        $this->actingAs($superAdmin)->put("/admin/landing-cms/contents/{$aboutSection->id}", [
            'redirect_tab' => 'content',
            'eyebrow' => 'Trusted Heritage',
            'title' => 'Bihar & National Plot Specialists',
            'subtitle' => 'Transparent residential and farmhouse plots.',
            'body' => 'Custom story saved from Super Admin CMS.',
            'mission_text' => 'Clear registry for every Indian family.',
            'promise_text' => 'Protected single allotment without confusion.',
            'image_file' => $aboutPhoto,
        ])->assertRedirect(route('admin.landing-cms.index', ['tab' => 'content']));

        $updatedAbout = $aboutSection->fresh();
        $this->assertNotNull($updatedAbout->meta['image'] ?? null);
        $this->assertStringStartsWith('cms-asset/', $updatedAbout->meta['image']);
        $this->get('/'.$updatedAbout->meta['image'])->assertOk();

        $this->get('/about')
            ->assertOk()
            ->assertSee('Bihar &amp; National Plot Specialists', false)
            ->assertSee('Custom story saved from Super Admin CMS.')
            ->assertSee('Clear registry for every Indian family.')
            ->assertSee($updatedAbout->meta['image']);

        // Add & verify gallery photo, then delete it
        $galleryPhoto = UploadedFile::fake()->image('boulevard.jpg', 1000, 700);
        $this->actingAs($superAdmin)->post('/admin/landing-cms/media', [
            'redirect_tab' => 'media',
            'type' => 'gallery',
            'title' => 'Main Gate Evening View',
            'subtitle' => 'Royal Gateway',
            'image_file' => $galleryPhoto,
        ])->assertRedirect(route('admin.landing-cms.index', ['tab' => 'media']));

        $media = LandingMediaItem::query()->where('title', 'Main Gate Evening View')->firstOrFail();
        $this->assertStringStartsWith('cms-asset/', (string) $media->image_path);
        $this->get('/'.$media->image_path)->assertOk();
        $this->get('/gallery')->assertOk()->assertSee('Main Gate Evening View')->assertSee($media->image_path);

        $this->actingAs($superAdmin)->delete("/admin/landing-cms/media/{$media->id}", ['redirect_tab' => 'media'])
            ->assertRedirect(route('admin.landing-cms.index', ['tab' => 'media']));
        $this->assertDatabaseMissing('landing_media_items', ['id' => $media->id]);

        // Upload Project Cover Photo & Description -> reflected on /projects
        $projPhoto = UploadedFile::fake()->image('project-cover.jpg', 900, 600);
        $this->actingAs($superAdmin)->post('/admin/projects', [
            'project_code' => 'PRJ-NEW-99',
            'name' => 'Saffron Greens Township',
            'location' => 'Patna Bypass',
            'rera_status' => 'REGISTERED',
            'status' => 'ACTIVE',
            'description' => 'Gated farmhouse & residential plots.',
            'is_featured_on_landing' => '1',
            'cover_image_file' => $projPhoto,
        ])->assertRedirect(route('admin.projects.index'));

        $project = Project::query()->where('project_code', 'PRJ-NEW-99')->firstOrFail();
        $this->assertStringStartsWith('cms-asset/', (string) $project->cover_image_path);
        $this->get('/projects')
            ->assertOk()
            ->assertSee('Saffron Greens Township')
            ->assertSee($project->cover_image_path);
    }
}
