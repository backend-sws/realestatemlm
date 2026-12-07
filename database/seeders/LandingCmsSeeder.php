<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LandingContent;
use App\Models\LandingFormOption;
use App\Models\LandingMediaItem;
use App\Models\PlotCorridor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LandingCmsSeeder extends Seeder
{
    public function run(): void
    {
        $corridors = [
            ['name' => 'East Bypass Corridor', 'tag' => 'High Growth', 'size_range_label' => '1,000 – 1,800 sq.ft', 'description' => '40ft internal avenues, underground utilities, and direct arterial connectivity.'],
            ['name' => 'Ring Road Sector', 'tag' => 'Residential Prime', 'size_range_label' => '1,200 – 2,400 sq.ft', 'description' => 'Gated villa plots framed by landscaped parks and private clubhouse access.'],
            ['name' => 'Highway Commercial Belt', 'tag' => 'Mixed-Use', 'size_range_label' => '1,500 – 3,200 sq.ft', 'description' => 'Corner and boulevard-facing commercial plots built for retail and showrooms.'],
            ['name' => 'Airport Link Zone', 'tag' => 'Future Ready', 'size_range_label' => '1,000 – 2,000 sq.ft', 'description' => 'Emerging residential enclave near transit hubs with verified title clarity.'],
            ['name' => 'Green Valley Enclave', 'tag' => 'Eco Township', 'size_range_label' => '1,100 – 1,800 sq.ft', 'description' => 'Tree-lined stone boulevards, rainwater harvesting, and quiet family living.'],
            ['name' => 'Metro Extension Phase', 'tag' => 'Investment Grade', 'size_range_label' => '1,250 – 2,200 sq.ft', 'description' => 'Planned urban plots with stone demarcation and milestone payment plans.'],
        ];

        foreach ($corridors as $index => $corridor) {
            PlotCorridor::query()->updateOrCreate(
                ['slug' => Str::slug($corridor['name'])],
                [
                    'name' => $corridor['name'],
                    'tag' => $corridor['tag'],
                    'size_range_label' => $corridor['size_range_label'],
                    'description' => $corridor['description'],
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]
            );
        }

        $formOptions = [
            ['group_key' => 'plot_dimension', 'label' => '1,000 – 1,400 sq.ft', 'value' => '1000-1400', 'sort_order' => 1],
            ['group_key' => 'plot_dimension', 'label' => '1,400 – 2,000 sq.ft', 'value' => '1400-2000', 'sort_order' => 2],
            ['group_key' => 'plot_dimension', 'label' => '2,000+ sq.ft (Villa / Corner)', 'value' => '2000+', 'sort_order' => 3],

            ['group_key' => 'advisory_intent', 'label' => 'Residential Self-Use', 'value' => 'residential_self_use', 'sort_order' => 1],
            ['group_key' => 'advisory_intent', 'label' => 'Commercial Boulevard Plot', 'value' => 'commercial_boulevard', 'sort_order' => 2],
            ['group_key' => 'advisory_intent', 'label' => 'Client Site Visit', 'value' => 'client_site_visit', 'sort_order' => 3],

            ['group_key' => 'inquiry_type', 'label' => 'Schedule Guided Site Visit', 'value' => 'site_visit', 'sort_order' => 1],
            ['group_key' => 'inquiry_type', 'label' => 'Plot Availability & Pricing', 'value' => 'plot_pricing', 'sort_order' => 2],
            ['group_key' => 'inquiry_type', 'label' => 'Associate Network Onboarding', 'value' => 'associate_onboarding', 'sort_order' => 3],
        ];

        foreach ($formOptions as $option) {
            LandingFormOption::query()->updateOrCreate(
                ['group_key' => $option['group_key'], 'value' => $option['value']],
                [
                    'label' => $option['label'],
                    'sort_order' => $option['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        $contents = [
            [
                'section_key' => 'hero',
                'eyebrow' => 'Plotted Townships • Advisory • Associate Network',
                'title' => 'Your compass in verified plotted real estate',
                'subtitle' => null,
                'body' => 'Discover RERA-documented residential and commercial plot corridors backed by clear title verification, concurrency-locked allotment, and an auditable associate network built strictly on real plot sales.',
                'cta_label' => 'Explore Developments',
                'cta_url' => '#featured-projects',
                'meta' => ['hero_image' => 'images/hero-township.jpg'],
            ],
            [
                'section_key' => 'advisory',
                'eyebrow' => 'Private Advisory Desk',
                'title' => 'Not found what you are looking for?',
                'subtitle' => null,
                'body' => 'Some of the finest corner, park-facing, and contiguous family plots are reserved through direct advisory requests rather than open listings. Tell us your preferred corridor, dimension, and timeline — our Sales Admin desk handles it discreetly with time-limited hold protection.',
                'cta_label' => 'Request a Private Callback',
                'cta_url' => '#callback-inquiry',
                'meta' => null,
            ],
            [
                'section_key' => 'launch_spotlight',
                'eyebrow' => 'New Development',
                'title' => 'Emerald Heights Phase II',
                'subtitle' => null,
                'body' => 'Anchored by a limestone & glass resident clubhouse, infinity water court, underground power distribution, and 24x7 gated security. Priority site visits are now open.',
                'cta_label' => 'Register priority site visit',
                'cta_url' => '#callback-inquiry',
                'meta' => [
                    'image' => 'images/plot-emerald-heights.jpg',
                    'highlights' => [
                        '40ft & 30ft Paved Boulevards',
                        'Clubhouse & Reflecting Pool',
                        'Underground Utilities & Drainage',
                        'Stone-Demarcated Villa Plots',
                    ],
                ],
            ],
            [
                'section_key' => 'footer',
                'eyebrow' => 'Your Compass in Plotted Real Estate',
                'title' => 'Advisory Hours & Compliance',
                'subtitle' => 'Mon–Sat, 10:00 AM – 6:30 PM IST',
                'body' => 'Dedicated residential & commercial plot advisory with concurrency-locked inventory, title verification, and a transparent differential associate commission plan backed strictly by verified sales.',
                'cta_label' => null,
                'cta_url' => null,
                'meta' => ['helpline' => '+91 90000 00000', 'office_city' => 'Patna, Bihar'],
            ],
        ];

        foreach ($contents as $content) {
            LandingContent::query()->updateOrCreate(
                ['section_key' => $content['section_key']],
                $content
            );
        }

        if (LandingMediaItem::query()->count() === 0) {
            $mediaItems = [
                ['type' => 'featured_project', 'title' => 'Green Valley Enclave', 'subtitle' => 'East Bypass Corridor • Available', 'body' => '1,000 – 1,800 sq.ft • East & North Corner Plots', 'image_path' => 'images/plot-green-valley.jpg', 'rating' => null, 'sort_order' => 1],
                ['type' => 'featured_project', 'title' => 'Emerald Heights Township', 'subtitle' => 'Ring Road Sector • RERA Review', 'body' => '1,200 – 2,400 sq.ft • Park-Facing Villa Plots', 'image_path' => 'images/plot-emerald-heights.jpg', 'rating' => null, 'sort_order' => 2],
                ['type' => 'featured_project', 'title' => 'Royal Gateway Estates', 'subtitle' => 'Highway Commercial Belt • Available', 'body' => '1,500 – 3,000 sq.ft • Main Boulevard Facing', 'image_path' => 'images/hero-township.jpg', 'rating' => null, 'sort_order' => 3],

                ['type' => 'gallery', 'title' => 'Grand Limestone Entrance Gateway', 'subtitle' => 'Royal Gateway Estates • Morning Light', 'body' => null, 'image_path' => 'images/hero-township.jpg', 'rating' => null, 'sort_order' => 1],
                ['type' => 'gallery', 'title' => '40ft Paved Boulevard & Plot Curbing', 'subtitle' => 'Green Valley Enclave • Underground Utilities', 'body' => null, 'image_path' => 'images/plot-green-valley.jpg', 'rating' => null, 'sort_order' => 2],
                ['type' => 'gallery', 'title' => 'Clubhouse & Infinity Reflecting Pool', 'subtitle' => 'Emerald Heights • Resident Amenities', 'body' => null, 'image_path' => 'images/plot-emerald-heights.jpg', 'rating' => null, 'sort_order' => 3],

                ['type' => 'testimonial', 'title' => 'Rajesh & Sunita Verma', 'subtitle' => 'Plot Owners • East Bypass Corridor', 'body' => 'From our first site visit to registry verification, every installment receipt and plot boundary document was crystal clear. Zero confusion on allotment.', 'image_path' => null, 'rating' => 5, 'sort_order' => 1],
                ['type' => 'testimonial', 'title' => 'Ankit Sharma', 'subtitle' => 'Senior Associate • Team Leader', 'body' => 'Duplicate-lead protection and transparent differential statements build genuine confidence in the field. Every rupee traces directly to verified plot sales.', 'image_path' => null, 'rating' => 5, 'sort_order' => 2],
                ['type' => 'testimonial', 'title' => 'CA Meera Kulkarni', 'subtitle' => 'Advisory & Audit Consultant', 'body' => 'Separating booking tokens from cleared brokerage confirmation and keeping immutable reversal trails makes financial audit effortless.', 'image_path' => null, 'rating' => 5, 'sort_order' => 3],

                ['type' => 'faq', 'title' => 'Is any commission paid just for registering or recruiting Associates?', 'subtitle' => null, 'body' => 'No. Commission is earned strictly on verified, completed plot sales and cleared brokerage received by the company. Joining, ID creation, or downline headcount generates ₹0 payout.', 'image_path' => null, 'rating' => null, 'sort_order' => 1],
                ['type' => 'faq', 'title' => 'How is double-booking of the same plot prevented?', 'subtitle' => null, 'body' => 'Plot holds and bookings execute inside database transactions with row-level locking and unique availability constraints, preventing concurrent booking of the same plot.', 'image_path' => null, 'rating' => null, 'sort_order' => 2],
                ['type' => 'faq', 'title' => 'What is the maximum commission cap in V1?', 'subtitle' => null, 'body' => 'The V1 commission cap is strictly 18% of cleared commissionable brokerage across the seller and their actual upline chain. Rates above 18% remain disabled without written owner policy sign-off.', 'image_path' => null, 'rating' => null, 'sort_order' => 3],
                ['type' => 'faq', 'title' => 'What happens if a plot booking is cancelled or refunded?', 'subtitle' => null, 'body' => 'If cancelled before eligibility, zero commission is created. If cancelled or refunded after approval or payout, original financial rows are preserved and an auditable reversal entry adjusts commission and business totals.', 'image_path' => null, 'rating' => null, 'sort_order' => 4],
                ['type' => 'faq', 'title' => 'Can another Associate view my PAN, bank account, or payout details?', 'subtitle' => null, 'body' => 'No. KYC, PAN, and bank details are encrypted, masked by default, and restricted strictly by server-side RBAC policies with audit logging.', 'image_path' => null, 'rating' => null, 'sort_order' => 5],
            ];

            foreach ($mediaItems as $item) {
                LandingMediaItem::query()->create($item);
            }
        }
    }
}
