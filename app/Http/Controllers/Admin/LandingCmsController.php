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
use Illuminate\View\View;

class LandingCmsController extends Controller
{
    public function __construct(
        private readonly LandingCmsService $landingCmsService,
    ) {}

    public function index(): View
    {
        return view('admin.landing-cms.index', $this->landingCmsService->getAdminCmsPayload());
    }

    public function storeCorridor(StorePlotCorridorRequest $request): RedirectResponse
    {
        $result = $this->landingCmsService->createCorridor($request->user(), $request->validated());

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

    public function toggleFormOption(Request $request, LandingFormOption $option): RedirectResponse
    {
        $result = $this->landingCmsService->toggleFormOption($option);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function updateContent(UpdateLandingContentRequest $request, LandingContent $content): RedirectResponse
    {
        $result = $this->landingCmsService->updateContentSection($request->user(), $content, $request->validated());

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function storeMediaItem(StoreLandingMediaRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('image_file')) {
            $storedPath = $request->file('image_file')->store('landing', 'public');
            $data['image_path'] = 'storage/'.$storedPath;
        }

        $result = $this->landingCmsService->createMediaItem($data);

        return $this->respondWithResult($request, $result, 'admin.landing-cms.index');
    }

    public function toggleMediaItem(Request $request, LandingMediaItem $item): RedirectResponse
    {
        $result = $this->landingCmsService->toggleMediaItem($item);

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
}
