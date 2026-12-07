<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\QualificationPeriod;
use App\Enums\SelfTargetMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePolicySettingsRequest;
use App\Http\Requests\Admin\UpdateRankSlabRequest;
use App\Models\AuditLog;
use App\Models\CompanySettings;
use App\Models\RankSlab;
use App\Services\CompanySettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly CompanySettingsService $settingsService,
    ) {}

    public function index(): View
    {
        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $rankSlabs = RankSlab::query()
            ->where('policy_version', $settings->policy_version)
            ->orderBy('rank_level')
            ->get();

        return view('admin.settings.index', [
            'settings' => $settings,
            'rankSlabs' => $rankSlabs,
            'qualificationPeriods' => QualificationPeriod::cases(),
            'selfTargetModes' => SelfTargetMode::cases(),
            'recentAudits' => AuditLog::query()->with('actor')->latest()->limit(30)->get(),
        ]);
    }

    public function updatePolicy(UpdatePolicySettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $result = $this->settingsService->updatePolicySettings($request->user(), $data, $data['reason']);

        return $this->respondWithResult($request, $result, 'admin.settings.index');
    }

    public function updateRankSlab(UpdateRankSlabRequest $request, RankSlab $slab): RedirectResponse
    {
        $data = $request->validated();
        $result = $this->settingsService->updateRankSlab($request->user(), $slab, $data, $data['reason']);

        return $this->respondWithResult($request, $result, 'admin.settings.index');
    }

    public function publishVersion(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $result = $this->settingsService->publishNewPolicyVersion($request->user(), $validated['reason']);

        return $this->respondWithResult($request, $result, 'admin.settings.index');
    }
}
