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

        $allProjects = Project::query()
            ->withCount([
                'plots as available_plots_count' => fn ($q) => $q->where('status', PlotStatus::Available->value),
                'plots as total_plots_count' => fn ($q) => $q->where('is_subdivided_parent', false),
            ])
            ->whereIn('status', ['ACTIVE', 'UPCOMING'])
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('location', 'like', $term)
                        ->orWhere('project_code', 'like', $term);
                });
            })
            ->orderByDesc('is_featured_on_landing')
            ->latest()
            ->get();

        $availablePlots = Plot::query()
            ->with('project')
            ->where('is_subdivided_parent', false)
            ->where('status', PlotStatus::Available->value)
            ->whereHas('project', fn ($q) => $q->whereIn('status', ['ACTIVE', 'UPCOMING']))
            ->when($projectId !== null && $projectId > 0, fn ($q) => $q->where('project_id', $projectId))
            ->when($facing !== '', fn ($q) => $q->where('facing', $facing))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('plot_number', 'like', $term)
                        ->orWhere('block_sector', 'like', $term)
                        ->orWhere('facing', 'like', $term)
                        ->orWhereHas('project', fn ($p) => $p->where('name', 'like', $term)->orWhere('location', 'like', $term));
                });
            })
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
        ];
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
     * @param  array{label: string, sort_order?: int}  $data
     */
    public function updateFormOption(LandingFormOption $option, array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($option, $data): ServiceResult {
            $before = $option->toArray();
            $option->update([
                'label' => $data['label'],
                'sort_order' => (int) ($data['sort_order'] ?? $option->sort_order),
            ]);

            $this->recordAudit('LANDING_FORM_OPTION_UPDATED', LandingFormOption::class, $option->id, before: $before, after: $option->fresh()->toArray());

            return $this->ok("Dropdown option '{$option->label}' updated.");
        });
    }

    /**
     * @param  array{eyebrow?: ?string, title: string, subtitle?: ?string, body?: ?string, cta_label?: ?string, cta_url?: ?string}  $data
     */
    public function updateContentSection(User $actor, LandingContent $content, array $data): ServiceResult
    {
        return $this->runInTransaction(function () use ($actor, $content, $data): ServiceResult {
            $before = $content->only(['eyebrow', 'title', 'subtitle', 'body', 'cta_label', 'cta_url']);

            $content->update([
                'eyebrow' => $data['eyebrow'] ?? $content->eyebrow,
                'title' => $data['title'],
                'subtitle' => $data['subtitle'] ?? null,
                'body' => $data['body'] ?? null,
                'cta_label' => $data['cta_label'] ?? null,
                'cta_url' => $data['cta_url'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $this->recordAudit(
                'LANDING_CONTENT_UPDATED',
                LandingContent::class,
                $content->id,
                before: $before,
                after: $content->only(['eyebrow', 'title', 'subtitle', 'body', 'cta_label', 'cta_url']),
            );

            return $this->ok("Section '{$content->section_key}' updated on the landing page.");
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
