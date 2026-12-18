<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\QualificationPeriod;
use App\Enums\SelfTargetMode;
use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdatePolicySettingsRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'min:3', 'max:150'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'max_commission_cap' => ['required', 'numeric', 'min:1', 'max:100'],
            'default_commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'qualification_period' => ['nullable', Rule::enum(QualificationPeriod::class)],
            'self_target_mode' => ['nullable', Rule::enum(SelfTargetMode::class)],
            'entry_rank_enabled' => ['nullable', 'boolean'],
            'payout_cycle' => ['required', 'string', 'in:MONTHLY,MANUAL'],
            'min_payout_threshold' => ['required', 'numeric', 'min:0'],
            'live_payout_enabled' => ['nullable', 'boolean'],
            'show_legacy_business_fields' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
