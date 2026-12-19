<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CompanySettings;
use App\Models\LandingContent;
use App\Models\LandingFormOption;
use App\Models\LandingInquiry;
use App\Models\LandingMediaItem;
use App\Models\Plot;
use App\Models\PlotCorridor;
use App\Models\Project;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\NormalizesContact;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LandingCmsService extends BaseService
{
    use NormalizesContact;

    /**
     * Load all dynamic public plot-township website data from database tables.
     * Excludes MLM compensation plans and internal commission rules from public pages.
     *
     * @param  array{search?: string, project_id?: int|null, facing?: string}  $filters
     * @return array<string, mixed>
     */
    public function getPublicLandingPayload(array $filters = []): array
    {
        $settings = CompanySettings::query()->latest('policy_version')->first();

        $plotCorridors = PlotCorridor::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $formOptions = LandingFormOption::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('group_key');

        $contents = LandingContent::query()
            ->get()
            ->keyBy('section_key');

        $mediaItems = LandingMediaItem::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('type');

        $liveFeaturedProjects = Project::query()
            ->withCount([
                'plots as available_plots_count' => fn ($q) => $q->where('status', PlotStatus::Available->value),
                'plots as total_plots_count' => fn ($q) => $q->where('is_subdivided_parent', false),
            ])
            ->whereIn('status', ['ACTIVE', 'UPCOMING'])
            ->orderByDesc('is_featured_on_landing')
            ->latest()
            ->limit(6)
            ->get();

        $search = trim((string) ($filters['search'] ?? ''));
        $projectId = $filters['project_id'] ?? null;
        $facing = trim((string) ($filters['facing'] ?? ''));
        $size = trim((string) ($filters['size'] ?? ''));

        $searchBase = trim((string) preg_replace('/\b(corridor|belt|zone)\b/i', '', $search));
        $searchTerms = array_values(array_unique(array_filter([$search, $searchBase])));

        $allProjects = Project::query()
            ->withCount([
                'plots as available_plots_count' => fn ($q) => $q->where('status', PlotStatus::Available->value),
                'plots as total_plots_count' => fn ($q) => $q->where('is_subdivided_parent', false),
            ])
            ->whereIn('status', ['ACTIVE', 'UPCOMING'])
            ->when($search !== '', function ($q) use ($searchTerms): void {
                $q->where(function ($sub) use ($searchTerms): void {
                    foreach ($searchTerms as $termWord) {
                        $term = '%'.$termWord.'%';
                        $sub->orWhere('name', 'like', $term)
                            ->orWhere('location', 'like', $term)
                            ->orWhere('project_code', 'like', $term);
                    }
                });
            })
            ->orderByDesc('is_featured_on_landing')
            ->latest()
            ->get();

        $availablePlotsQuery = Plot::query()
            ->with('project')
            ->where('is_subdivided_parent', false)
            ->where('status', PlotStatus::Available->value)
            ->whereHas('project', fn ($q) => $q->whereIn('status', ['ACTIVE', 'UPCOMING']))
            ->when($projectId !== null && $projectId > 0, fn ($q) => $q->where('project_id', $projectId))
            ->when($facing !== '', fn ($q) => $q->whereRaw('LOWER(facing) = ?', [strtolower($facing)]))
            ->when($search !== '', function ($q) use ($searchTerms): void {
                $q->where(function ($sub) use ($searchTerms): void {
                    foreach ($searchTerms as $termWord) {
                        $term = '%'.$termWord.'%';
                        $sub->orWhere('plot_number', 'like', $term)
                            ->orWhere('block_sector', 'like', $term)
                            ->orWhere('facing', 'like', $term)
                            ->orWhereHas('project', fn ($p) => $p->where('name', 'like', $term)->orWhere('location', 'like', $term));
                    }
                });
            });

        if ($size !== '') {
            $this->applyPlotSizeFilter($availablePlotsQuery, $size);
        }

        $availablePlots = $availablePlotsQuery
            ->orderBy('project_id')
            ->orderBy('plot_number')
            ->paginate(12)
            ->withQueryString();

        $inquiryTypes = $formOptions->get('inquiry_type', collect())
            ->reject(fn ($opt): bool => $opt->value === 'associate_onboarding')
            ->values();

        return [
            'settings' => $settings,
            'plotCorridors' => $plotCorridors,
            'plotDimensionOptions' => $formOptions->get('plot_dimension', collect()),
            'advisoryIntentOptions' => $formOptions->get('advisory_intent', collect()),
            'inquiryTypeOptions' => $inquiryTypes,
            'contents' => $contents,
            'liveFeaturedProjects' => $liveFeaturedProjects,
            'allProjects' => $allProjects,
            'availablePlots' => $availablePlots,
            'featuredProjects' => $mediaItems->get('featured_project', collect()),
            'galleryItems' => $mediaItems->get('gallery', collect()),
            'testimonials' => $mediaItems->get('testimonial', collect()),
            'faqs' => $mediaItems->get('faq', collect()),
            'projectSearch' => $search,
            'selectedProjectId' => $projectId,
            'selectedFacing' => $facing,
            'selectedSize' => $size,
        ];
    }

    private function applyPlotSizeFilter(Builder $query, string $size): void
    {
        $normalized = str_replace([',', '–', '—'], ['', '-', '-'], $size);

        if (preg_match('/(\d+)\s*[x×]\s*(\d+)/i', $normalized, $dimMatch)) {
            $area = (float) ((int) $dimMatch[1] * (int) $dimMatch[2]);
            $query->whereBetween('area', [$area * 0.9, $area * 1.1]);

            return;
        }

        preg_match_all('/\d+(?:\.\d+)?/', $normalized, $matches);
        $numbers = array_map('floatval', $matches[0] ?? []);

        if (count($numbers) >= 2) {
            $min = min($numbers[0], $numbers[1]);
            $max = max($numbers[0], $numbers[1]);
            $query->whereBetween('area', [$min, $max]);

            return;
        }

        if (count($numbers) === 1) {
            $val = $numbers[0];
            if (str_contains($normalized, '+') || preg_match('/\b(above|min|over)\b/i', $normalized)) {
                $query->where('area', '>=', $val);
            } elseif (str_contains($normalized, '<') || preg_match('/\b(below|under|max|upto)\b/i', $normalized)) {
                $query->where('area', '<=', $val);
            } else {
                $query->whereBetween('area', [$val * 0.85, $val * 1.15]);
            }
        }
    }

    /**
     * Persist a public site-visit or callback inquiry dynamically validated against CMS dropdowns.
     *
     * @param  array{full_name: string, mobile: string, preferred_area: string, plot_dimension?: ?string, inquiry_type: string}  $data
     */
    public function storeInquiry(array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($data): ServiceResult {
            $normalizedMobile = $this->normalizeMobile($data['mobile']);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException('Please enter a valid 10-digit Indian mobile number.', 'INVALID_MOBILE');
            }

            $referredAssociateId = session('referred_by_associate_id');

            $inquiry = LandingInquiry::query()->create([
                'full_name' => trim($data['full_name']),
                'mobile' => trim($data['mobile']),
                'normalized_mobile' => $normalizedMobile,
                'preferred_area' => $data['preferred_area'],
                'plot_dimension' => $data['plot_dimension'] ?? null,
                'inquiry_type' => $data['inquiry_type'],
                'referred_by_associate_id' => $referredAssociateId ? (int) $referredAssociateId : null,
                'status' => 'NEW',
            ]);

            $this->recordAudit(
                action: 'LANDING_INQUIRY_SUBMITTED',
                entityType: LandingInquiry::class,
                entityId: $inquiry->id,
                after: [
                    'full_name' => $inquiry->full_name,
                    'normalized_mobile' => $normalizedMobile,
                    'preferred_area' => $inquiry->preferred_area,
                    'inquiry_type' => $inquiry->inquiry_type,
                ],
                reason: 'Public landing callback / site-visit inquiry recorded.',
            );

            return $this->ok(
                "Thank you, {$inquiry->full_name}. Our property advisory desk will contact you shortly.",
                $inquiry,
                201,
            );
        });
    }

    /**
     * Load CMS management collections for Super Admin with optional filters and pagination.
     *
     * @param  array{media_type?: string, inquiry_status?: string, inquiry_search?: string}  $filters
     * @return array<string, mixed>
     */
    public function getAdminCmsPayload(array $filters = []): array
    {
        $this->ensureDefaultSections();

        $mediaType = $filters['media_type'] ?? '';
        $inquiryStatus = $filters['inquiry_status'] ?? '';
        $inquirySearch = $filters['inquiry_search'] ?? '';

        return [
            'corridors' => PlotCorridor::query()->orderBy('sort_order')->orderBy('id')->get(),
            'formOptions' => LandingFormOption::query()->orderBy('group_key')->orderBy('sort_order')->get(),
            'contents' => LandingContent::query()->orderBy('section_key')->get(),
            'mediaItems' => LandingMediaItem::query()
                ->when($mediaType !== '', fn ($q) => $q->where('type', $mediaType))
                ->orderBy('type')
                ->orderBy('sort_order')
                ->paginate(10, ['*'], 'media_page')
                ->withQueryString(),
            'galleryList' => LandingMediaItem::query()->where('type', 'gallery')->orderBy('sort_order')->latest('id')->get(),
            'faqList' => LandingMediaItem::query()->where('type', 'faq')->orderBy('sort_order')->latest('id')->get(),
            'testimonialList' => LandingMediaItem::query()->where('type', 'testimonial')->orderBy('sort_order')->latest('id')->get(),
            'featuredProjectList' => LandingMediaItem::query()->where('type', 'featured_project')->orderBy('sort_order')->latest('id')->get(),
            'inquiries' => LandingInquiry::query()
                ->when($inquiryStatus !== '', fn ($q) => $q->where('status', $inquiryStatus))
                ->when($inquirySearch !== '', function ($query) use ($inquirySearch): void {
                    $term = '%'.trim($inquirySearch).'%';
                    $query->where('full_name', 'like', $term)
                        ->orWhere('normalized_mobile', 'like', $term)
                        ->orWhere('preferred_area', 'like', $term);
                })
                ->latest()
                ->paginate(10, ['*'], 'inquiry_page')
                ->withQueryString(),
            'mediaTypeFilter' => $mediaType,
            'inquiryStatusFilter' => $inquiryStatus,
            'inquirySearch' => $inquirySearch,
            'companySettings' => CompanySettings::query()->latest('policy_version')->first(),
        ];
    }

    /**
     * @param  array{name: string, tag: string, size_range_label: string, description: string, sort_order?: int}  $data
     */
    public function createCorridor(User $actor, array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($actor, $data): ServiceResult {
            $slug = Str::slug($data['name']);
            if (PlotCorridor::query()->where('slug', $slug)->exists()) {
                throw new BusinessRuleException('A plot corridor with this name already exists.', 'DUPLICATE_CORRIDOR');
            }

            $corridor = PlotCorridor::query()->create([
                'name' => $data['name'],
                'slug' => $slug,
                'tag' => $data['tag'],
                'size_range_label' => $data['size_range_label'],
                'description' => $data['description'],
                'sort_order' => (int) ($data['sort_order'] ?? (PlotCorridor::query()->max('sort_order') + 1)),
                'is_active' => true,
            ]);

            $this->recordAudit('LANDING_CORRIDOR_CREATED', PlotCorridor::class, $corridor->id, after: $corridor->toArray(), reason: "Added by {$actor->name}");

            return $this->ok("Plot corridor '{$corridor->name}' added to landing page & form dropdowns.", $corridor, 201);
        });
    }

    public function toggleCorridor(PlotCorridor $corridor): ServiceResult
    {
        return $this->runInTransaction(function () use ($corridor): ServiceResult {
            $before = ['is_active' => $corridor->is_active];
            $corridor->update(['is_active' => ! $corridor->is_active]);

            $this->recordAudit('LANDING_CORRIDOR_TOGGLED', PlotCorridor::class, $corridor->id, before: $before, after: ['is_active' => $corridor->is_active]);

            return $this->ok("Corridor '{$corridor->name}' status updated.");
        });
    }

    /**
     * @param  array{name: string, tag: string, size_range_label: string, description: string, sort_order?: int}  $data
     */
    public function updateCorridor(PlotCorridor $corridor, array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($corridor, $data): ServiceResult {
            $before = $corridor->toArray();
            $slug = Str::slug($data['name']);

            if (PlotCorridor::query()->where('slug', $slug)->where('id', '!=', $corridor->id)->exists()) {
                throw new BusinessRuleException('Another corridor already uses this name.', 'DUPLICATE_CORRIDOR');
            }

            $corridor->update([
                'name' => $data['name'],
                'slug' => $slug,
                'tag' => $data['tag'],
                'size_range_label' => $data['size_range_label'],
                'description' => $data['description'],
                'sort_order' => (int) ($data['sort_order'] ?? $corridor->sort_order),
            ]);

            $this->recordAudit('LANDING_CORRIDOR_UPDATED', PlotCorridor::class, $corridor->id, before: $before, after: $corridor->fresh()->toArray());

            return $this->ok("Corridor '{$corridor->name}' updated.", $corridor);
        });
    }

    /**
     * @param  array{group_key: string, label: string, value?: ?string, sort_order?: int}  $data
     */
    public function createFormOption(array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($data): ServiceResult {
            $rawValue = isset($data['value']) && trim($data['value']) !== ''
                ? trim($data['value'])
                : Str::slug($data['label'], '_');
            $value = strtolower($rawValue);

            if (LandingFormOption::query()->where('group_key', $data['group_key'])->where('value', $value)->exists()) {
                throw new BusinessRuleException('This dropdown option already exists in the selected group.', 'DUPLICATE_OPTION');
            }

            $option = LandingFormOption::query()->create([
                'group_key' => $data['group_key'],
                'label' => $data['label'],
                'value' => $value,
                'sort_order' => (int) ($data['sort_order'] ?? (LandingFormOption::query()->where('group_key', $data['group_key'])->max('sort_order') + 1)),
                'is_active' => true,
            ]);

            $this->recordAudit('LANDING_FORM_OPTION_CREATED', LandingFormOption::class, $option->id, after: $option->toArray());

            return $this->ok("Dropdown option '{$option->label}' added.", $option, 201);
        });
    }

    public function toggleFormOption(LandingFormOption $option): ServiceResult
    {
        return $this->runInTransaction(function () use ($option): ServiceResult {
            $option->update(['is_active' => ! $option->is_active]);
            $this->recordAudit('LANDING_FORM_OPTION_TOGGLED', LandingFormOption::class, $option->id, after: ['is_active' => $option->is_active]);

            return $this->ok("Form option '{$option->label}' updated.");
        });
    }

    /**
     * @param  array{label: string, value?: ?string, sort_order?: int}  $data
     */
    public function updateFormOption(LandingFormOption $option, array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($option, $data): ServiceResult {
            $before = $option->toArray();
            $value = isset($data['value']) && trim($data['value']) !== ''
                ? strtolower(trim($data['value']))
                : $option->value;

            $option->update([
                'label' => $data['label'],
                'value' => $value,
                'sort_order' => (int) ($data['sort_order'] ?? $option->sort_order),
            ]);

            $this->recordAudit('LANDING_FORM_OPTION_UPDATED', LandingFormOption::class, $option->id, before: $before, after: $option->fresh()->toArray());

            return $this->ok("Dropdown option '{$option->label}' updated.");
        });
    }

    /**
     * Ensure every public website page and key section has an editable LandingContent record.
     */
    public function ensureDefaultSections(): void
    {
        $defaults = [
            'hero' => [
                'eyebrow' => 'Deoghar Branch • Verified Clear-Title Plots',
                'title' => 'Own a Clear-Title Plot in Growing Deoghar',
                'subtitle' => 'Residential, Commercial & Farmhouse Plots Across Airport Link, Jasidih Road & AIIMS Corridor',
                'body' => 'Explore well-demarcated plotted townships across Deoghar, Jharkhand — minutes from Deoghar Airport, AIIMS, and Jasidih Junction, complete with 40ft & 30ft black-top roads, landscaped parks, and transparent Jharkhand registry.',
                'cta_label' => 'Explore Deoghar Plots',
                'cta_url' => '/projects',
                'meta' => ['hero_image' => 'images/hero-deoghar-township.jpg', 'image' => 'images/hero-deoghar-township.jpg'],
            ],
            'home_welcome' => [
                'eyebrow' => 'Welcome To Deoghar Branch',
                'title' => 'Planned Plotted Communities Built for Deoghar Families',
                'subtitle' => null,
                'body' => 'Our Deoghar Branch brings clear-title residential, commercial, and scenic hillside plots along Deoghar’s fastest-appreciating corridors — Kunda Airport Link Road, Jasidih Express Belt, AIIMS Deoghar, and Trikut-Tapovan. Every layout features stone boundary demarcation, wide internal roads, drainage, and digital receipt clarity.',
                'cta_label' => 'Read About Deoghar Branch',
                'cta_url' => '/about',
                'meta' => ['image' => 'images/deoghar-plots-avenue.jpg', 'inset_image' => 'images/deoghar-park-amenities.jpg'],
            ],
            'launch_spotlight' => [
                'eyebrow' => 'Deoghar Featured Launch',
                'title' => 'Trikut Green Enclave — Deoghar',
                'subtitle' => null,
                'body' => 'Signature gated plotted township near Deoghar Airport & Trikut corridor featuring a sandstone entrance arch, 40ft & 30ft wide avenues, solar streetlights, community park, and clear title registry. Guided family site visits run daily.',
                'cta_label' => 'Book A Deoghar Site Visit',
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
            'advisory' => [
                'eyebrow' => 'Deoghar Property Advisory Desk',
                'title' => 'Looking for the right residential or commercial plot in Deoghar?',
                'subtitle' => null,
                'body' => 'From your first guided site visit to final registry handover in Deoghar, our dedicated team ensures transparent pricing, verified allotment, and digital payment receipts.',
                'cta_label' => 'Book a Free Site Visit',
                'cta_url' => '/contact',
                'meta' => null,
            ],
            'about_page' => [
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
            'projects_page' => [
                'eyebrow' => 'Deoghar Plots & Projects',
                'title' => 'Available Plots & Townships in Deoghar',
                'subtitle' => 'Browse active residential, commercial, and farmhouse plot projects across Jasidih Road, Airport Link, AIIMS Belt, and Trikut Hills.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            'gallery_page' => [
                'eyebrow' => 'Deoghar Site Gallery',
                'title' => 'Deoghar Site & Township Photo Gallery',
                'subtitle' => 'Take a visual tour of our Deoghar entrance gates, 40ft & 30ft paved boulevards, corner commercial plots, community parks, and hillside enclaves.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            'faq_page' => [
                'eyebrow' => 'Deoghar Buyer Guide',
                'title' => 'Plot Buying Guide & FAQs — Deoghar',
                'subtitle' => 'Simple, step-by-step clarity on choosing a Deoghar plot, site visits, digital payment receipts, and final Jharkhand registry.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            'contact_page' => [
                'eyebrow' => 'Deoghar Branch Office',
                'title' => 'Contact Deoghar Desk & Book a Site Visit',
                'subtitle' => 'Connect with our Deoghar Branch team for live plot availability, Airport/Jasidih site tours, pricing breakup, or document inspection.',
                'body' => null,
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
            'footer' => [
                'eyebrow' => 'Deoghar Branch • Clear-Title Plots',
                'title' => 'Deoghar Office & Site Visit Hours',
                'subtitle' => 'Mon–Sun, 9:30 AM – 6:30 PM IST',
                'body' => 'Deoghar Branch plotted townships featuring clear Jharkhand legal titles, wide paved internal roads, stone demarcation, parks, and transparent digital receipts.',
                'cta_label' => null,
                'cta_url' => null,
                'meta' => null,
            ],
        ];

        foreach ($defaults as $key => $attributes) {
            LandingContent::query()->firstOrCreate(
                ['section_key' => $key],
                $attributes,
            );
        }
    }

    /**
     * @param  array{eyebrow?: ?string, title: string, subtitle?: ?string, body?: ?string, cta_label?: ?string, cta_url?: ?string, highlights_text?: ?string}  $data
     */
    public function updateContentSection(User $actor, LandingContent $content, array $data, ?UploadedFile $imageFile = null): ServiceResult
    {
        return $this->runInTransaction(function () use ($actor, $content, $data, $imageFile): ServiceResult {
            $before = $content->only(['eyebrow', 'title', 'subtitle', 'body', 'cta_label', 'cta_url', 'meta']);
            $meta = is_array($content->meta) ? $content->meta : [];

            if ($imageFile !== null) {
                $oldImage = (string) ($meta['image'] ?? $meta['hero_image'] ?? '');
                if (str_starts_with($oldImage, 'cms-asset/')) {
                    Storage::disk('local')->delete('cms/'.basename($oldImage));
                }

                $storedPath = Storage::disk('local')->putFile('cms', $imageFile);
                $publicPath = 'cms-asset/'.basename((string) $storedPath);
                $meta['image'] = $publicPath;

                if ($content->section_key === 'hero') {
                    $meta['hero_image'] = $publicPath;
                }
            }

            if (array_key_exists('highlights_text', $data) && $data['highlights_text'] !== null && trim($data['highlights_text']) !== '') {
                $lines = array_values(array_filter(array_map(
                    static fn (string $line): string => trim($line),
                    preg_split('/\r\n|\r|\n/', $data['highlights_text']) ?: [],
                )));

                if ($lines !== []) {
                    $meta['highlights'] = $lines;
                }
            }

            if (array_key_exists('mission_text', $data) && $data['mission_text'] !== null && trim($data['mission_text']) !== '') {
                $meta['mission'] = trim($data['mission_text']);
            }

            if (array_key_exists('promise_text', $data) && $data['promise_text'] !== null && trim($data['promise_text']) !== '') {
                $meta['promise'] = trim($data['promise_text']);
            }

            $content->update([
                'eyebrow' => $data['eyebrow'] ?? $content->eyebrow,
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? $content->subtitle,
                'body' => $data['body'] ?? $content->body,
                'cta_label' => $data['cta_label'] ?? $content->cta_label,
                'cta_url' => $data['cta_url'] ?? $content->cta_url,
                'meta' => $meta !== [] ? $meta : null,
                'updated_by' => $actor->id,
            ]);

            $this->recordAudit(
                'LANDING_CONTENT_UPDATED',
                LandingContent::class,
                $content->id,
                before: $before,
                after: $content->only(['eyebrow', 'title', 'subtitle', 'body', 'cta_label', 'cta_url', 'meta']),
            );

            return $this->ok("Section '{$content->section_key}' updated on the website.");
        });
    }

    /**
     * @param  array{type: string, title: string, subtitle?: ?string, body?: ?string, image_path?: ?string, rating?: ?int}  $data
     */
    public function createMediaItem(array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($data): ServiceResult {
            $item = LandingMediaItem::query()->create([
                'type' => $data['type'],
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'body' => $data['body'] ?? null,
                'image_path' => $data['image_path'] ?? null,
                'rating' => $data['rating'] ?? null,
                'sort_order' => (int) (LandingMediaItem::query()->where('type', $data['type'])->max('sort_order') + 1),
                'is_active' => true,
            ]);

            $this->recordAudit('LANDING_MEDIA_CREATED', LandingMediaItem::class, $item->id, after: $item->toArray());

            return $this->ok("Item '{$item->title}' added to {$item->type}.", $item, 201);
        });
    }

    public function toggleMediaItem(LandingMediaItem $item): ServiceResult
    {
        return $this->runInTransaction(function () use ($item): ServiceResult {
            $item->update(['is_active' => ! $item->is_active]);
            $this->recordAudit('LANDING_MEDIA_TOGGLED', LandingMediaItem::class, $item->id, after: ['is_active' => $item->is_active]);

            return $this->ok("Landing item '{$item->title}' updated.");
        });
    }

    /**
     * @param  array{title: string, subtitle?: ?string, body?: ?string, image_path?: ?string, rating?: ?int}  $data
     */
    public function updateMediaItem(LandingMediaItem $item, array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($item, $data): ServiceResult {
            $before = $item->toArray();
            $item->update([
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'body' => $data['body'] ?? null,
                'image_path' => $data['image_path'] ?? $item->image_path,
                'rating' => $data['rating'] ?? $item->rating,
            ]);

            $this->recordAudit('LANDING_MEDIA_UPDATED', LandingMediaItem::class, $item->id, before: $before, after: $item->fresh()->toArray());

            return $this->ok("Landing item '{$item->title}' updated.");
        });
    }

    public function deleteMediaItem(LandingMediaItem $item): ServiceResult
    {
        return $this->runInTransaction(function () use ($item): ServiceResult {
            $before = $item->toArray();

            if (! empty($item->image_path) && str_starts_with((string) $item->image_path, 'cms-asset/')) {
                Storage::disk('local')->delete('cms/'.basename((string) $item->image_path));
            }

            $itemId = $item->id;
            $title = $item->title;
            $item->delete();

            $this->recordAudit('LANDING_MEDIA_DELETED', LandingMediaItem::class, $itemId, before: $before);

            return $this->ok("Item '{$title}' deleted from website CMS.");
        });
    }

    public function updateInquiryStatus(LandingInquiry $inquiry, string $status, ?string $notes = null): ServiceResult
    {
        return $this->runInTransaction(function () use ($inquiry, $status, $notes): ServiceResult {
            $before = $inquiry->only(['status', 'notes']);
            $inquiry->update([
                'status' => $status,
                'notes' => $notes ?? $inquiry->notes,
            ]);

            $this->recordAudit('LANDING_INQUIRY_UPDATED', LandingInquiry::class, $inquiry->id, before: $before, after: $inquiry->only(['status', 'notes']));

            return $this->ok("Inquiry #{$inquiry->id} marked as {$status}.");
        });
    }

    /**
     * Update Website Brand Name, Tagline, Support Contact, Logo, and Browser Favicon.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBranding(
        User $actor,
        array $data,
        ?UploadedFile $logoFile = null,
        ?UploadedFile $faviconFile = null,
    ): ServiceResult {
        return $this->runInTransaction(function () use ($actor, $data, $logoFile, $faviconFile): ServiceResult {
            $settings = CompanySettings::query()->latest('policy_version')->lockForUpdate()->firstOrFail();
            $before = $settings->only([
                'company_name',
                'brand_tagline',
                'support_phone',
                'support_email',
                'office_address',
                'advisory_hours',
                'logo_path',
                'favicon_path',
            ]);

            $logoPath = $settings->logo_path;
            if (! empty($data['remove_logo'])) {
                $logoPath = null;
            }
            if ($logoFile !== null) {
                $logoPath = Storage::disk('local')->putFile('branding', $logoFile);
            }

            $faviconPath = $settings->favicon_path;
            if (! empty($data['remove_favicon'])) {
                $faviconPath = null;
            }
            if ($faviconFile !== null) {
                $faviconPath = Storage::disk('local')->putFile('branding', $faviconFile);
            }

            $settings->update([
                'company_name' => trim((string) $data['company_name']),
                'brand_tagline' => ! empty($data['brand_tagline']) ? trim((string) $data['brand_tagline']) : null,
                'support_phone' => ! empty($data['support_phone']) ? trim((string) $data['support_phone']) : null,
                'support_email' => ! empty($data['support_email']) ? trim((string) $data['support_email']) : null,
                'office_address' => ! empty($data['office_address']) ? trim((string) $data['office_address']) : null,
                'advisory_hours' => ! empty($data['advisory_hours']) ? trim((string) $data['advisory_hours']) : null,
                'logo_path' => $logoPath,
                'favicon_path' => $faviconPath,
            ]);

            $this->recordAudit(
                action: 'WEBSITE_BRANDING_UPDATED',
                entityType: CompanySettings::class,
                entityId: $settings->id,
                before: $before,
                after: $settings->fresh()->only(array_keys($before)),
                reason: "Updated by {$actor->name}",
            );

            return $this->ok('Website brand name, logo, favicon & contact details updated.', $settings->fresh());
        });
    }
}
