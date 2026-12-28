<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFormOptionRequest;
use App\Http\Requests\Admin\StoreLandingMediaRequest;
use App\Http\Requests\Admin\StorePlotCorridorRequest;
use App\Http\Requests\Admin\UpdateLandingContentRequest;
use App\Models\LandingContent;
use App\Models\LandingFormOption;
use App\Models\LandingInquiry;
use App\Models\LandingMediaItem;
use App\Models\PlotCorridor;
use App\Services\LandingCmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LandingCmsController extends Controller
{
    public function __construct(
        private readonly LandingCmsService $landingCmsService,
    ) {}

    public function index(Request $request): View
    {
        $payload = $this->landingCmsService->getAdminCmsPayload([
            'media_type' => $request->string('media_type')->toString(),
            'inquiry_status' => $request->string('inquiry_status')->toString(),
            'inquiry_search' => $request->string('inquiry_search')->toString(),
        ]);

        return view('admin.landing-cms.index', $payload);
    }

    public function storeCorridor(StorePlotCorridorRequest $request): RedirectResponse
    {
        $result = $this->landingCmsService->createCorridor($request->user(), $request->validated());

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function updateCorridor(StorePlotCorridorRequest $request, PlotCorridor $corridor): RedirectResponse
    {
        $result = $this->landingCmsService->updateCorridor($corridor, $request->validated());

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function toggleCorridor(Request $request, PlotCorridor $corridor): RedirectResponse
    {
        $result = $this->landingCmsService->toggleCorridor($corridor);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function storeFormOption(StoreFormOptionRequest $request): RedirectResponse
    {
        $result = $this->landingCmsService->createFormOption($request->validated());

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function updateFormOption(Request $request, LandingFormOption $option): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'min:2', 'max:120'],
            'value' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $result = $this->landingCmsService->updateFormOption($option, $validated);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function toggleFormOption(Request $request, LandingFormOption $option): RedirectResponse
    {
        $result = $this->landingCmsService->toggleFormOption($option);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function updateContent(UpdateLandingContentRequest $request, LandingContent $content): RedirectResponse
    {
        $result = $this->landingCmsService->updateContentSection(
            $request->user(),
            $content,
            $request->validated(),
            $request->file('image_file'),
        );

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function storeMediaItem(StoreLandingMediaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image_file')) {
            $storedPath = Storage::disk('local')->putFile('cms', $request->file('image_file'));
            $data['image_path'] = 'cms-asset/'.basename((string) $storedPath);
        }

        $result = $this->landingCmsService->createMediaItem($data);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function updateMediaItem(Request $request, LandingMediaItem $item): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'subtitle' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:1500'],
            'image_file' => ['nullable', 'image', 'max:4096'],
            'rating' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        if ($request->hasFile('image_file')) {
            $storedPath = Storage::disk('local')->putFile('cms', $request->file('image_file'));
            $validated['image_path'] = 'cms-asset/'.basename((string) $storedPath);
        }

        $result = $this->landingCmsService->updateMediaItem($item, $validated);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function toggleMediaItem(Request $request, LandingMediaItem $item): RedirectResponse
    {
        $result = $this->landingCmsService->toggleMediaItem($item);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function destroyMediaItem(Request $request, LandingMediaItem $item): RedirectResponse
    {
        $result = $this->landingCmsService->deleteMediaItem($item);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function updateInquiry(Request $request, LandingInquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:NEW,CONTACTED,ARCHIVED'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->landingCmsService->updateInquiryStatus($inquiry, $validated['status'], $validated['notes'] ?? null);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function updateBranding(Request $request): RedirectResponse
    {
        $rawSocialLinks = $request->input('social_links');
        if (is_array($rawSocialLinks)) {
            $normalizedSocials = [];
            foreach ($rawSocialLinks as $key => $url) {
                $cleanUrl = trim((string) $url);
                if ($cleanUrl !== '' && ! preg_match('/^https?:\/\//i', $cleanUrl)) {
                    $cleanUrl = 'https://'.ltrim($cleanUrl, '/');
                }
                $normalizedSocials[$key] = $cleanUrl !== '' ? $cleanUrl : null;
            }
            $request->merge(['social_links' => $normalizedSocials]);
        }

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'min:2', 'max:120'],
            'brand_tagline' => ['nullable', 'string', 'max:160'],
            'support_phone' => ['nullable', 'string', 'max:32'],
            'support_email' => ['nullable', 'email', 'max:160'],
            'office_address' => ['nullable', 'string', 'max:255'],
            'advisory_hours' => ['nullable', 'string', 'max:120'],
            'social_links' => ['nullable', 'array'],
            'social_links.*' => ['nullable', 'url:http,https', 'max:255'],
            'logo_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'favicon_file' => ['nullable', 'file', 'mimes:ico,png,jpg,jpeg,svg', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ]);

        $result = $this->landingCmsService->updateBranding(
            $request->user(),
            $validated,
            $request->file('logo_file'),
            $request->file('favicon_file'),
        );

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index', ['tab' => 'branding']);
    }
}
