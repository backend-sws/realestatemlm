<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LandingInquiryRequest;
use App\Models\CompanySettings;
use App\Services\LandingCmsService;
use Illuminate\Http\RedirectResponse;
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

    public function submitInquiry(LandingInquiryRequest $request): RedirectResponse
    {
        $result = $this->landingCmsService->storeInquiry($request->validated());

        return $this->respondWithResult($request, $result, 'landing')
            ->setTargetUrl(route('landing').'#callback-inquiry');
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
}
