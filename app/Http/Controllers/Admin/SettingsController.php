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
use App\Services\IdFormatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly CompanySettingsService $settingsService,
        private readonly IdFormatService $idFormatService,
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
            'idFormats' => $this->idFormatService->getMergedFormats($settings),
            'sidebarTheme' => $settings->resolvedSidebarTheme(),
            'sidebarPresets' => CompanySettings::sidebarPresets(),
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

    public function updateIdFormats(Request $request): RedirectResponse
    {
        $allowedKeys = array_keys(IdFormatService::defaults());
        $validated = $request->validate([
            'formats' => ['required', 'array'],
            'formats.*.prefix' => ['required', 'string', 'max:20'],
            'formats.*.mode' => ['required', 'string', 'in:sequential,random'],
            'formats.*.next_number' => ['required', 'integer', 'min:1', 'max:99999999'],
            'formats.*.padding' => ['required', 'integer', 'min:1', 'max:10'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $before = $this->idFormatService->getMergedFormats($settings);
        $updated = [];

        foreach ($allowedKeys as $key) {
            $input = $validated['formats'][$key] ?? $before[$key];
            $updated[$key] = [
                'label' => $before[$key]['label'],
                'prefix' => trim((string) $input['prefix']),
                'mode' => (string) $input['mode'],
                'next_number' => (int) $input['next_number'],
                'padding' => (int) $input['padding'],
            ];
        }

        $settings->forceFill(['id_formats' => $updated])->save();

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'ID_FORMATS_UPDATED',
            'entity_type' => CompanySettings::class,
            'entity_id' => $settings->id,
            'before_state' => $before,
            'after_state' => $updated,
            'reason' => $validated['reason'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('admin.settings.index', ['tab' => 'ids'])
            ->with('status', 'ID & Code generation formats updated successfully.');
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'preset' => ['nullable', 'string', 'max:40'],
            'bg_start' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bg_end' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'accent' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_mode' => ['required', 'string', 'in:dark,light'],
        ]);

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $before = $settings->resolvedSidebarTheme();

        $theme = [
            'preset' => (string) ($validated['preset'] ?: 'custom'),
            'bg_start' => $validated['bg_start'],
            'bg_end' => $validated['bg_end'],
            'accent' => $validated['accent'],
            'text_mode' => $validated['text_mode'],
        ];

        $settings->forceFill(['sidebar_theme' => $theme])->save();

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'SIDEBAR_THEME_UPDATED',
            'entity_type' => CompanySettings::class,
            'entity_id' => $settings->id,
            'before_state' => $before,
            'after_state' => $theme,
            'reason' => 'Updated panel sidebar color palette',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('admin.settings.index', ['tab' => 'theme'])
            ->with('status', 'Panel Color Palette updated successfully.');
    }

    public function updateBankAccounts(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'banks' => ['nullable', 'array'],
            'banks.*.bank_name' => ['nullable', 'string', 'max:120'],
            'banks.*.account_holder' => ['nullable', 'string', 'max:120'],
            'banks.*.account_number' => ['nullable', 'string', 'max:40'],
            'banks.*.ifsc_code' => ['nullable', 'string', 'max:20'],
            'banks.*.branch_name' => ['nullable', 'string', 'max:120'],
        ]);

        $clean = collect($validated['banks'] ?? [])
            ->filter(fn (array $row): bool => trim((string) ($row['bank_name'] ?? '')) !== '')
            ->map(fn (array $row): array => [
                'bank_name' => trim((string) $row['bank_name']),
                'account_holder' => trim((string) ($row['account_holder'] ?? '')),
                'account_number' => trim((string) ($row['account_number'] ?? '')),
                'ifsc_code' => strtoupper(trim((string) ($row['ifsc_code'] ?? ''))),
                'branch_name' => trim((string) ($row['branch_name'] ?? '')),
            ])
            ->values()
            ->all();

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $before = $settings->bank_accounts;
        $settings->forceFill(['bank_accounts' => $clean])->save();

        AuditLog::query()->create([
            'actor_id' => $request->user()->id,
            'action' => 'COMPANY_BANK_ACCOUNTS_UPDATED',
            'entity_type' => CompanySettings::class,
            'entity_id' => $settings->id,
            'before_state' => ['bank_accounts' => $before],
            'after_state' => ['bank_accounts' => $clean],
            'reason' => 'Updated company bank accounts from Company Policy settings',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('admin.settings.index', ['tab' => 'policy'])
            ->with('status', count($clean).' company bank account(s) saved. Booking dropdown updated.');
    }
}
