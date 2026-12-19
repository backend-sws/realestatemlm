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
        $legacyCorridorSlugs = [
            'east-bypass-corridor',
            'ring-road-sector',
            'highway-commercial-belt',
            'airport-link-zone',
            'green-valley-enclave',
            'metro-extension-phase',
        ];

        $corridors = [
            [
                'name' => 'Deoghar – Jasidih Road Corridor',
                'tag' => 'High Growth',
                'size_range_label' => '1,000 – 2,000 sq.ft',
                'description' => 'Fast-appreciating residential & corner plots near Jasidih Junction, wide 40ft internal avenues, and instant registry support.',
            ],
            [
                'name' => 'Deoghar Airport Link Road (Kunda)',
                'tag' => 'Residential Prime',
                'size_range_label' => '1,200 – 2,400 sq.ft',
                'description' => 'Gated family townships minutes from Deoghar International Airport with boundary walls, streetlights, and parks.',
            ],
            [
                'name' => 'AIIMS Deoghar & Sarawan Belt',
                'tag' => 'Medical Hub Belt',
                'size_range_label' => '1,000 – 1,800 sq.ft',
                'description' => 'Well-planned family plots close to AIIMS Deoghar, schools, and daily conveniences with clear Jharkhand title.',
            ],
            [
                'name' => 'Trikut Hill & Dumka Road Enclave',
                'tag' => 'Scenic Farmhouse',
                'size_range_label' => '1,500 – 3,200 sq.ft',
                'description' => 'Peaceful green villa & farmhouse plots framed by scenic Trikut hills and 30ft stone-curbed roads.',
            ],
            [
                'name' => 'Tapovan – Rikhiya Road Sector',
                'tag' => 'Eco Township',
                'size_range_label' => '1,100 – 2,000 sq.ft',
                'description' => 'Serene tree-lined residential blocks in Deoghar with drainage lines, solar street lights, and park access.',
            ],
            [
                'name' => 'Baidyanath Circular Commercial Belt',
                'tag' => 'Commercial Plots',
                'size_range_label' => '1,400 – 3,000 sq.ft',
                'description' => 'Main-road commercial & mixed-use plots ideal for showrooms, clinics, guesthouses, and retail spaces.',
            ],
        ];

        PlotCorridor::query()->whereIn('slug', $legacyCorridorSlugs)->delete();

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

            ['group_key' => 'advisory_intent', 'label' => 'Residential Home Plot (Deoghar)', 'value' => 'residential_self_use', 'sort_order' => 1],
            ['group_key' => 'advisory_intent', 'label' => 'Commercial Road Plot', 'value' => 'commercial_boulevard', 'sort_order' => 2],
            ['group_key' => 'advisory_intent', 'label' => 'Weekend Farmhouse / Investment', 'value' => 'client_site_visit', 'sort_order' => 3],

            ['group_key' => 'inquiry_type', 'label' => 'Schedule Deoghar Site Visit', 'value' => 'site_visit', 'sort_order' => 1],
            ['group_key' => 'inquiry_type', 'label' => 'Deoghar Plot Availability & Price', 'value' => 'plot_pricing', 'sort_order' => 2],
            ['group_key' => 'inquiry_type', 'label' => 'Commercial & Farmhouse Plot Inquiry', 'value' => 'farmhouse_plot', 'sort_order' => 3],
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
                'eyebrow' => 'Deoghar Branch • Verified Clear-Title Plots',
                'title' => 'Own a Clear-Title Plot in Growing Deoghar',
                'subtitle' => 'Residential, Commercial & Farmhouse Plots Across Airport Link, Jasidih Road & AIIMS Corridor',
                'body' => 'Explore well-demarcated plotted townships across Deoghar, Jharkhand — minutes from Deoghar Airport, AIIMS, and Jasidih Junction, complete with 40ft & 30ft black-top roads, landscaped parks, and transparent Jharkhand registry.',
                'cta_label' => 'Explore Deoghar Plots',
                'cta_url' => '/projects',
                'meta' => ['hero_image' => 'images/hero-deoghar-township.jpg', 'image' => 'images/hero-deoghar-township.jpg'],
            ],
            [
                'section_key' => 'home_welcome',
                'eyebrow' => 'Welcome To Deoghar Branch',
                'title' => 'Planned Plotted Communities Built for Deoghar Families',
                'subtitle' => null,
                'body' => 'Our Deoghar Branch brings clear-title residential, commercial, and scenic hillside plots along Deoghar’s fastest-appreciating corridors — Kunda Airport Link Road, Jasidih Express Belt, AIIMS Deoghar, and Trikut-Tapovan. Every layout features stone boundary demarcation, wide internal roads, drainage, and digital receipt clarity.',
                'cta_label' => 'Read About Deoghar Branch',
                'cta_url' => '/about',
                'meta' => [
                    'image' => 'images/deoghar-plots-avenue.jpg',
                    'inset_image' => 'images/deoghar-park-amenities.jpg',
                ],
            ],
            [
                'section_key' => 'advisory',
                'eyebrow' => 'Deoghar Property Advisory Desk',
                'title' => 'Looking for the right residential or commercial plot in Deoghar?',
                'subtitle' => null,
                'body' => 'Whether you want a peaceful home plot near AIIMS & Jasidih, a highway commercial corner plot, or a lush farmhouse plot near Trikut Hills, our Deoghar branch team guides your site tour with complete paper clarity.',
                'cta_label' => 'Book a Deoghar Site Visit',
                'cta_url' => '/contact',
                'meta' => null,
            ],
            [
                'section_key' => 'launch_spotlight',
                'eyebrow' => 'Deoghar Featured Launch',
                'title' => 'Trikut Green Enclave — Deoghar',
                'subtitle' => null,
                'body' => 'Signature gated plotted township near Deoghar Airport & Trikut corridor featuring a sandstone entrance arch, 40ft & 30ft wide avenues, solar streetlights, community park, and clear title registry. Guided family site visits run daily.',
                'cta_label' => 'Schedule Priority Visit',
                'cta_url' => '/contact',
                'meta' => [
                    'image' => 'images/deoghar-hills-township.jpg',
                    'highlights' => [
                        'Minutes From Deoghar Airport & AIIMS',
                        '40ft & 30ft Paved Black-Top Avenues',
                        'Boundary Pillars & Solar Streetlights',
                        'Instant Digital Receipt & Clear Registry',
                    ],
                ],
            ],
            [
                'section_key' => 'about_page',
                'eyebrow' => 'Deoghar Branch Heritage',
                'title' => 'Trusted Plotted Townships in Deoghar & Santhal Pargana',
                'subtitle' => 'Building clear-title residential, commercial, and farmhouse plot communities across Deoghar with wide paved roads and complete documentation transparency.',
                'body' => 'Every family buying land in Deoghar deserves 100% peace of mind — verified Jharkhand land records, visible stone demarcation pillars, paved roads, and honest allotment without double-booking risk.',
                'cta_label' => 'Browse Deoghar Plots',
                'cta_url' => '/projects',
                'meta' => [
                    'image' => 'images/hero-deoghar-township.jpg',
                    'mission' => 'Deliver dispute-free plots in Deoghar with clear title deeds, physical boundary demarcation, and digital payment tracking.',
                    'promise' => 'Single-allotment protection so the exact Deoghar plot you select stays locked exclusively for your family.',
                ],
            ],
            [
                'section_key' => 'projects_page',
                'eyebrow' => 'Deoghar Plots & Projects',
                'title' => 'Available Plots & Townships in Deoghar',
                'subtitle' => 'Browse active residential, commercial, and farmhouse plot projects across Jasidih Road, Airport Link, AIIMS Belt, and Trikut Hills.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'gallery_page',
                'eyebrow' => 'Deoghar Site Gallery',
                'title' => 'Deoghar Site & Township Photo Gallery',
                'subtitle' => 'Take a visual tour of our Deoghar entrance gates, 40ft & 30ft paved boulevards, corner commercial plots, community parks, and hillside enclaves.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'faq_page',
                'eyebrow' => 'Deoghar Buyer Guide',
                'title' => 'Plot Buying Guide & FAQs — Deoghar',
                'subtitle' => 'Simple, step-by-step clarity on choosing a Deoghar plot, site visits, digital payment receipts, and final Jharkhand registry.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'contact_page',
                'eyebrow' => 'Deoghar Branch Office',
                'title' => 'Contact Deoghar Desk & Book a Site Visit',
                'subtitle' => 'Connect with our Deoghar Branch team for live plot availability, Airport/Jasidih site tours, pricing breakup, or document inspection.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            [
                'section_key' => 'footer',
                'eyebrow' => 'Deoghar Branch • Clear-Title Plots',
                'title' => 'Deoghar Office & Site Visit Hours',
                'subtitle' => 'Mon–Sun, 9:30 AM – 6:30 PM IST',
                'body' => 'Deoghar Branch plotted townships featuring clear Jharkhand legal titles, wide paved internal roads, stone demarcation, parks, and transparent digital receipts.',
                'cta_label' => null,
                'cta_url' => null,
                'meta' => ['helpline' => '+91 98765 43210', 'office_city' => 'Deoghar, Jharkhand'],
            ],
        ];

        foreach ($contents as $content) {
            LandingContent::query()->updateOrCreate(
                ['section_key' => $content['section_key']],
                $content
            );
        }

        // Remove legacy placeholder-image seeded items (preserve admin-uploaded cms-asset items)
        LandingMediaItem::query()
            ->where(function ($query): void {
                $query->where('image_path', 'like', 'images/hero-township%')
                    ->orWhere('image_path', 'like', 'images/plot-green-valley%')
                    ->orWhere('image_path', 'like', 'images/plot-emerald-heights%')
                    ->orWhereIn('title', [
                        'Rajesh & Sunita Verma',
                        'Manjit Kumar',
                        'Gautam Sharma',
                        'Are the residential & farmhouse plots verified with clear legal title?',
                        'How is double-booking of the same plot prevented?',
                        'Can I schedule a guided family site visit before booking?',
                        'How do plot buyers receive payment receipts and registry papers?',
                        'What sizes and facings are available in active townships?',
                    ]);
            })
            ->delete();

        $mediaItems = [
            [
                'type' => 'featured_project',
                'title' => 'Deoghar Avenue Greens',
                'subtitle' => 'Jasidih – Deoghar Road • Available',
                'body' => '1,000 – 1,800 sq.ft • Gated Residential & Corner Plots',
                'image_path' => 'images/deoghar-plots-avenue.jpg',
                'rating' => null,
                'sort_order' => 1,
            ],
            [
                'type' => 'featured_project',
                'title' => 'Trikut Hills Villa Enclave',
                'subtitle' => 'Deoghar Airport Link • Ready for Visit',
                'body' => '1,200 – 2,400 sq.ft • Hill-View & Park-Facing Plots',
                'image_path' => 'images/deoghar-hills-township.jpg',
                'rating' => null,
                'sort_order' => 2,
            ],
            [
                'type' => 'featured_project',
                'title' => 'Jasidih Express Commercial',
                'subtitle' => 'Deoghar – Jasidih Belt • Available',
                'body' => '1,400 – 3,000 sq.ft • 40ft Main Road Commercial Plots',
                'image_path' => 'images/deoghar-commercial-plots.jpg',
                'rating' => null,
                'sort_order' => 3,
            ],

            [
                'type' => 'gallery',
                'title' => 'Grand Sandstone Entrance Gateway',
                'subtitle' => 'Deoghar Branch Township • Main 40ft Avenue',
                'body' => null,
                'image_path' => 'images/hero-deoghar-township.jpg',
                'rating' => null,
                'sort_order' => 1,
            ],
            [
                'type' => 'gallery',
                'title' => 'Demarcated Residential Plot Layout',
                'subtitle' => 'Deoghar – Jasidih Road • Boundary Pillars & Black-Top Roads',
                'body' => null,
                'image_path' => 'images/deoghar-plots-avenue.jpg',
                'rating' => null,
                'sort_order' => 2,
            ],
            [
                'type' => 'gallery',
                'title' => 'Trikut Hills Gated Community',
                'subtitle' => 'Airport Link Road, Deoghar • Villa Plot Boulevards',
                'body' => null,
                'image_path' => 'images/deoghar-hills-township.jpg',
                'rating' => null,
                'sort_order' => 3,
            ],
            [
                'type' => 'gallery',
                'title' => 'Main Highway Commercial Plots',
                'subtitle' => 'Jasidih Express Belt • Wide Paved Service Road',
                'body' => null,
                'image_path' => 'images/deoghar-commercial-plots.jpg',
                'rating' => null,
                'sort_order' => 4,
            ],
            [
                'type' => 'gallery',
                'title' => 'Landscaped Community Park & Gazebo',
                'subtitle' => 'Deoghar Enclave • Morning Walking Track & Play Area',
                'body' => null,
                'image_path' => 'images/deoghar-park-amenities.jpg',
                'rating' => null,
                'sort_order' => 5,
            ],
            [
                'type' => 'gallery',
                'title' => 'Tapovan – Trikut Farmhouse Plots',
                'subtitle' => 'Deoghar Green Belt • Orchard & Weekend Retreat Layout',
                'body' => null,
                'image_path' => 'images/deoghar-farmhouse-enclave.jpg',
                'rating' => null,
                'sort_order' => 6,
            ],

            [
                'type' => 'testimonial',
                'title' => 'Prakash & Anjali Jha',
                'subtitle' => 'Plot Owners • Jasidih Road, Deoghar',
                'body' => 'Our family visited the site near Jasidih Road and saw proper boundary pillars and wide black-top roads ready before booking. Every installment receipt is visible online.',
                'image_path' => null,
                'rating' => 5,
                'sort_order' => 1,
            ],
            [
                'type' => 'testimonial',
                'title' => 'Sanjeev Barnwal',
                'subtitle' => 'Home Buyer • Kunda Airport Link, Deoghar',
                'body' => 'From the first guided tour near Deoghar Airport to final registry verification, the Deoghar Branch team kept every document transparent and hassle-free.',
                'image_path' => null,
                'rating' => 5,
                'sort_order' => 2,
            ],
            [
                'type' => 'testimonial',
                'title' => 'Dr. Vivek Mishra',
                'subtitle' => 'Plot Owner • AIIMS Corridor, Deoghar',
                'body' => 'Clean title verification and exact plot lock without any confusion gave me confidence to invest in a residential plot close to AIIMS Deoghar.',
                'image_path' => null,
                'rating' => 5,
                'sort_order' => 3,
            ],

            [
                'type' => 'faq',
                'title' => 'Are Deoghar residential & commercial plots verified with clear legal title?',
                'subtitle' => null,
                'body' => 'Yes. Every Deoghar township includes verified title records, project layout drawings, and physical boundary pillar inspection prior to booking.',
                'image_path' => null,
                'rating' => null,
                'sort_order' => 1,
            ],
            [
                'type' => 'faq',
                'title' => 'Where are your active Deoghar plot projects located?',
                'subtitle' => null,
                'body' => 'Our plots are located across Deoghar’s top growth belts including Deoghar–Jasidih Road, Kunda Airport Link Road, AIIMS Sarawan Corridor, Tapovan–Rikhiya, and Trikut Hill Enclave.',
                'image_path' => null,
                'rating' => null,
                'sort_order' => 2,
            ],
            [
                'type' => 'faq',
                'title' => 'How is double-booking of the same plot prevented?',
                'subtitle' => null,
                'body' => 'Our system locks the selected plot number immediately at booking confirmation so no two buyers can ever be allotted the same plot.',
                'image_path' => null,
                'rating' => null,
                'sort_order' => 3,
            ],
            [
                'type' => 'faq',
                'title' => 'Can I schedule a guided family site visit in Deoghar before booking?',
                'subtitle' => null,
                'body' => 'Yes! Use the Book Site Visit form on our website to schedule a free guided visit across our Deoghar townships any day of the week.',
                'image_path' => null,
                'rating' => null,
                'sort_order' => 4,
            ],
            [
                'type' => 'faq',
                'title' => 'How do Deoghar buyers get payment receipts and registry documents?',
                'subtitle' => null,
                'body' => 'Every buyer receives access to the Customer Portal with official booking invoices, installment receipts, and verified registry records 24×7.',
                'image_path' => null,
                'rating' => null,
                'sort_order' => 5,
            ],
        ];

        foreach ($mediaItems as $item) {
            LandingMediaItem::query()->updateOrCreate(
                ['type' => $item['type'], 'title' => $item['title']],
                [
                    'subtitle' => $item['subtitle'],
                    'body' => $item['body'],
                    'image_path' => $item['image_path'],
                    'rating' => $item['rating'],
                    'sort_order' => $item['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        LandingFormOption::query()->where('value', 'associate_onboarding')->update(['is_active' => false]);
    }
}
