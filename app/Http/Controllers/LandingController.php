<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LandingInquiryRequest;
use App\Models\CompanySettings;
use App\Services\LandingCmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LandingController extends Controller
{
    public function __construct(
        private readonly LandingCmsService $landingCmsService,
    ) {}

    public function index(): View
    {
        return view('landing', $this->landingCmsService->getPublicLandingPayload());
    }

    public function about(): View
    {
        return view('public.about', $this->landingCmsService->getPublicLandingPayload());
    }

    public function projects(Request $request): View
    {
        $payload = $this->landingCmsService->getPublicLandingPayload([
            'search' => $request->string('search')->toString(),
            'project_id' => $request->filled('project_id') ? $request->integer('project_id') : null,
            'facing' => $request->string('facing')->toString(),
            'size' => $request->string('size')->toString(),
        ]);

        return view('public.projects', $payload);
    }

    public function gallery(): View
    {
        return view('public.gallery', $this->landingCmsService->getPublicLandingPayload());
    }

    public function faq(): View
    {
        return view('public.faq', $this->landingCmsService->getPublicLandingPayload());
    }

    public function contact(Request $request): View
    {
        return view('public.contact', array_merge(
            $this->landingCmsService->getPublicLandingPayload(),
            [
                'prefilledArea' => $request->string('area')->toString(),
                'prefilledSize' => $request->string('size')->toString(),
                'prefilledPlot' => $request->string('plot')->toString(),
            ],
        ));
    }

    public function submitInquiry(LandingInquiryRequest $request): RedirectResponse
    {
        $result = $this->landingCmsService->storeInquiry($request->validated());

        $targetRoute = $request->string('source_page')->toString() === 'contact'
            ? route('public.contact').'#callback-inquiry'
            : route('landing').'#callback-inquiry';

        return $this->respondWithResult($request, $result, 'landing')
            ->setTargetUrl($targetRoute);
    }

    public function privacy(): View
    {
        return view('policies.privacy');
    }

    public function terms(): View
    {
        return view('policies.terms');
    }

    public function refund(): View
    {
        return view('policies.refund');
    }

    public function rera(): View
    {
        return view('policies.rera');
    }

    public function brandAsset(string $type): BinaryFileResponse
    {
        $settings = CompanySettings::query()->latest('policy_version')->first();

        $path = match ($type) {
            'logo' => $settings?->logo_path,
            'favicon' => $settings?->favicon_path,
            default => null,
        };

        abort_if(empty($path) || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function cmsAsset(string $filename): BinaryFileResponse
    {
        $safeFilename = basename($filename);
        $path = "cms/{$safeFilename}";

        abort_if(! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
