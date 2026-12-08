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
            ['group_key' => 'inquiry_type', 'label' => 'Farmhouse & Villa Plot Inquiry', 'value' => 'farmhouse_plot', 'sort_order' => 3],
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
                'eyebrow' => 'Approved Townships • Clear Title Plots',
                'title' => 'Realise Your Dream of Owning a Verified Plot',
                'subtitle' => null,
                'body' => 'Explore well-planned residential, villa, and farmhouse plot townships with 40ft & 30ft wide paved roads, lush parks, clear legal titles, and hassle-free registry assistance.',
                'cta_label' => 'Explore Plots & Projects',
                'cta_url' => '/projects',
                'meta' => ['hero_image' => 'images/hero-township.jpg', 'image' => 'images/hero-township.jpg'],
            ],
            [
                'section_key' => 'home_welcome',
                'eyebrow' => 'Welcome To Our Plotted World',
                'title' => 'Planned Residential & Farmhouse Townships',
                'subtitle' => null,
                'body' => 'We develop clear-title residential plots, gated villa townships, and managed farmhouse layouts designed for Indian families and long-term investors. Every project is planned with wide internal roads, proper drainage, boundary demarcation, and clean registry paperwork.',
                'cta_label' => 'Read More About Us',
                'cta_url' => '/about',
                'meta' => ['image' => 'images/plot-green-valley.jpg'],
            ],
            [
                'section_key' => 'advisory',
                'eyebrow' => 'Plot Advisory Desk',
                'title' => 'Looking for the right plot size or corner facing?',
                'subtitle' => null,
                'body' => 'Whether you want an East-facing family residential plot, a highway commercial corner plot, or a weekend farmhouse layout, our property advisors guide you on site with complete paperwork clarity.',
                'cta_label' => 'Book a Free Site Visit',
                'cta_url' => '/contact',
                'meta' => null,
            ],
            [
                'section_key' => 'launch_spotlight',
                'eyebrow' => 'Featured Township Launch',
                'title' => 'Emerald Heights Phase II',
                'subtitle' => null,
                'body' => 'Gated plotted township featuring a grand entrance gate, landscaped green parks, underground utilities, meditation lawn, and 24×7 security. Family site visits open daily.',
                'cta_label' => 'Schedule Priority Site Visit',
                'cta_url' => '/contact',
                'meta' => [
                    'image' => 'images/plot-emerald-heights.jpg',
                    'highlights' => [
                        '40ft & 30ft Paved Boulevards',
                        'Clubhouse & Landscaped Parks',
                        'Underground Utilities & Drainage',
                        'Stone-Demarcated Corner Plots',
                    ],
                ],
            ],
            [
                'section_key' => 'about_page',
                'eyebrow' => 'Who We Are',
                'title' => 'Planned Indian Townships Built on Legal Clarity',
                'subtitle' => 'Building trusted plotted communities across growing Indian corridors with clear titles, wide roads, and family-first amenities.',
                'body' => 'Every family buying land deserves complete transparency — verified registry papers, actual boundary demarcation, wide internal roads, and reliable infrastructure before stepping onto the plot.',
                'cta_label' => 'Browse Plots',
                'cta_url' => '/projects',
                'meta' => [
                    'image' => 'images/hero-township.jpg',
                    'mission' => 'Deliver dispute-free residential and farmhouse plots with 100% digital receipt & registry transparency.',
                    'promise' => 'Lock-safe plot allotment so the exact plot you choose stays protected solely for your family.',
                ],
            ],
            [
                'section_key' => 'projects_page',
                'eyebrow' => 'Plots & Projects',
                'title' => 'Available Plots & Townships',
                'subtitle' => 'Browse active residential, commercial, and farmhouse plot townships with sizes, road widths, facings, and instant inquiry links.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'gallery_page',
                'eyebrow' => 'Gallery',
                'title' => 'Site & Project Photo Gallery',
                'subtitle' => 'Take a visual tour of our entrance gates, 40ft & 30ft wide paved boulevards, landscaped parks, and township developments.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'faq_page',
                'eyebrow' => 'FAQ & Buyer Guide',
                'title' => 'Plot Buying Guide & FAQs',
                'subtitle' => 'Simple, step-by-step clarity on choosing a plot, reserving without double-booking risk, payment receipts, and final registry.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'contact_page',
                'eyebrow' => 'Contact Us',
                'title' => 'Contact Us & Book a Site Visit',
                'subtitle' => 'Speak directly with our advisory desk for plot availability, site tours, payment schedules, or legal paperwork review.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'footer',
                'eyebrow' => 'Trusted Indian Plotted Developments',
                'title' => 'Site Visit Hours & Office Desk',
                'subtitle' => 'Mon–Sat, 10:00 AM – 6:30 PM IST',
                'body' => 'Trusted residential, villa, and farmhouse plot developments featuring clear legal titles, wide paved boulevards, green parks, and transparent buyer documentation.',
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
                ['type' => 'featured_project', 'title' => 'Emerald Heights Township', 'subtitle' => 'Ring Road Sector • Ready for Visit', 'body' => '1,200 – 2,400 sq.ft • Park-Facing Villa Plots', 'image_path' => 'images/plot-emerald-heights.jpg', 'rating' => null, 'sort_order' => 2],
                ['type' => 'featured_project', 'title' => 'Royal Gateway Estates', 'subtitle' => 'Highway Commercial Belt • Available', 'body' => '1,500 – 3,000 sq.ft • Main Boulevard Facing', 'image_path' => 'images/hero-township.jpg', 'rating' => null, 'sort_order' => 3],

                ['type' => 'gallery', 'title' => 'Grand Limestone Entrance Gateway', 'subtitle' => 'Royal Gateway Estates • Morning Light', 'body' => null, 'image_path' => 'images/hero-township.jpg', 'rating' => null, 'sort_order' => 1],
                ['type' => 'gallery', 'title' => '40ft Paved Boulevard & Plot Curbing', 'subtitle' => 'Green Valley Enclave • Underground Utilities', 'body' => null, 'image_path' => 'images/plot-green-valley.jpg', 'rating' => null, 'sort_order' => 2],
                ['type' => 'gallery', 'title' => 'Clubhouse & Infinity Reflecting Pool', 'subtitle' => 'Emerald Heights • Resident Amenities', 'body' => null, 'image_path' => 'images/plot-emerald-heights.jpg', 'rating' => null, 'sort_order' => 3],

                ['type' => 'testimonial', 'title' => 'Rajesh & Sunita Verma', 'subtitle' => 'Plot Owners • East Bypass Corridor', 'body' => 'From our first site visit to registry verification, every installment receipt and plot boundary document was crystal clear. Zero confusion on allotment.', 'image_path' => null, 'rating' => 5, 'sort_order' => 1],
                ['type' => 'testimonial', 'title' => 'Manjit Kumar', 'subtitle' => 'Home Buyer • Green Valley Enclave', 'body' => 'Wide paved roads, clean boundary marking, and immediate registry papers gave our family full peace of mind.', 'image_path' => null, 'rating' => 5, 'sort_order' => 2],
                ['type' => 'testimonial', 'title' => 'Gautam Sharma', 'subtitle' => 'Villa Plot Owner • Ring Road Sector', 'body' => 'Our customer portal shows every installment receipt and plot invoice clearly. Truly transparent Indian developer experience.', 'image_path' => null, 'rating' => 5, 'sort_order' => 3],

                ['type' => 'faq', 'title' => 'Are the residential & farmhouse plots verified with clear legal title?', 'subtitle' => null, 'body' => 'Yes. Every project displays its verified layout plan, boundary dimensions, and legal title registers prior to booking.', 'image_path' => null, 'rating' => null, 'sort_order' => 1],
                ['type' => 'faq', 'title' => 'How is double-booking of the same plot prevented?', 'subtitle' => null, 'body' => 'Every plot reservation locks the exact plot number immediately during booking so no two buyers can ever book the same plot.', 'image_path' => null, 'rating' => null, 'sort_order' => 2],
                ['type' => 'faq', 'title' => 'Can I schedule a guided family site visit before booking?', 'subtitle' => null, 'body' => 'Yes! Use the Contact / Book Site Visit page to request a complimentary guided site visit with road, facing, and corner plot inspection.', 'image_path' => null, 'rating' => null, 'sort_order' => 3],
                ['type' => 'faq', 'title' => 'How do plot buyers receive payment receipts and registry papers?', 'subtitle' => null, 'body' => 'All registered buyers get a Customer Portal login where official booking invoices, installment payment slips, and verified registry documents are available 24×7.', 'image_path' => null, 'rating' => null, 'sort_order' => 4],
                ['type' => 'faq', 'title' => 'What sizes and facings are available in active townships?', 'subtitle' => null, 'body' => 'We offer 1,000 sq.ft to 3,200+ sq.ft residential, park-facing, commercial boulevard, and East/North/West facing corner plots across multiple growth corridors.', 'image_path' => null, 'rating' => null, 'sort_order' => 5],
            ];

            foreach ($mediaItems as $item) {
                LandingMediaItem::query()->create($item);
            }
        } else {
            $replacements = [
                'Is any commission paid just for registering or recruiting Associates?' => [
                    'title' => 'Are the residential & farmhouse plots verified with clear legal title?',
                    'body' => 'Yes. Every project displays its verified layout plan, boundary dimensions, and legal title registers prior to booking.',
                ],
                'Are the residential & farmhouse plots RERA documented with clear title?' => [
                    'title' => 'Are the residential & farmhouse plots verified with clear legal title?',
                    'body' => 'Yes. Every project displays its verified layout plan, boundary dimensions, and legal title registers prior to booking.',
                ],
                'What is the maximum commission cap in V1?' => [
                    'title' => 'Can I schedule a guided family site visit before booking?',
                    'body' => 'Yes! Use the Contact / Book Site Visit page to request a complimentary guided site visit with road, facing, and corner plot inspection.',
                ],
                'What happens if a plot booking is cancelled or refunded?' => [
                    'title' => 'How do plot buyers receive payment receipts and registry papers?',
                    'body' => 'All registered buyers get a Customer Portal login where official booking invoices, installment payment slips, and verified registry documents are available 24×7.',
                ],
                'Can another Associate view my PAN, bank account, or payout details?' => [
                    'title' => 'What sizes and facings are available in active townships?',
                    'body' => 'We offer 1,000 sq.ft to 3,200+ sq.ft residential, park-facing, commercial boulevard, and East/North/West facing corner plots across multiple growth corridors.',
                ],
                'Ankit Sharma' => [
                    'title' => 'Manjit Kumar',
                    'subtitle' => 'Home Buyer • Green Valley Enclave',
                    'body' => 'Wide paved roads, clean boundary marking, and immediate registry papers gave our family full peace of mind.',
                ],
                'CA Meera Kulkarni' => [
                    'title' => 'Gautam Sharma',
                    'subtitle' => 'Villa Plot Owner • Ring Road Sector',
                    'body' => 'Our customer portal shows every installment receipt and plot invoice clearly. Truly transparent Indian developer experience.',
                ],
            ];

            foreach ($replacements as $legacyTitle => $updatedValues) {
                LandingMediaItem::query()->where('title', $legacyTitle)->update($updatedValues);
            }

            LandingMediaItem::query()
                ->where('subtitle', 'Ring Road Sector • RERA Review')
                ->update(['subtitle' => 'Ring Road Sector • Ready for Visit']);
        }

        LandingFormOption::query()->where('value', 'associate_onboarding')->update(['is_active' => false]);
    }
}
