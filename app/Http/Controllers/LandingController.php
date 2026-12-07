<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LandingInquiryRequest;
use App\Models\CompanySettings;
use App\Models\RankSlab;
use App\Traits\Auditable;
use App\Traits\NormalizesContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LandingController extends Controller
{
    use Auditable;
    use NormalizesContact;

    public function index(): View
    {
        $settings = CompanySettings::query()->latest('policy_version')->first();
        $rankSlabs = RankSlab::query()
            ->where('policy_version', $settings?->policy_version ?? 1)
            ->orderBy('rank_level')
            ->get();

        return view('landing', [
            'settings' => $settings,
            'rankSlabs' => $rankSlabs,
        ]);
    }

    public function submitInquiry(LandingInquiryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $normalizedMobile = $this->normalizeMobile($data['mobile']);

        $this->recordAudit(
            action: 'LANDING_INQUIRY_SUBMITTED',
            entityType: 'LandingInquiry',
            entityId: $normalizedMobile ?? 'guest',
            after: [
                'full_name' => $data['full_name'],
                'mobile' => $normalizedMobile,
                'preferred_area' => $data['preferred_area'],
                'inquiry_type' => $data['inquiry_type'],
            ],
            reason: 'Public callback / guided site-visit inquiry from landing page.',
        );

        return redirect()
            ->to(route('landing').'#callback-inquiry')
            ->with('toast', [
                'type' => 'success',
                'message' => 'Thank you, '.$data['full_name'].'. Our property advisory desk will contact you shortly.',
            ]);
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
