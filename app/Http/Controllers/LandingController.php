<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LandingInquiryRequest;
use App\Services\LandingCmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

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
}
