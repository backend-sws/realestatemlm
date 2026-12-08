<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QualificationPeriod;
use App\Enums\SelfTargetMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'company_name',
    'brand_tagline',
    'support_phone',
    'support_email',
    'office_address',
    'advisory_hours',
    'logo_path',
    'favicon_path',
    'currency',
    'timezone',
    'max_commission_cap',
    'qualification_period',
    'self_target_mode',
    'entry_rank_enabled',
    'commissionable_brokerage_rule',
    'sale_eligibility_rule',
    'rank_snapshot_timing',
    'payout_cycle',
    'min_payout_threshold',
    'processing_charge_enabled',
    'live_payout_enabled',
    'policy_version',
    'approved_by',
    'approved_at',
])]
class CompanySettings extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_commission_cap' => 'decimal:2',
            'min_payout_threshold' => 'decimal:2',
            'entry_rank_enabled' => 'boolean',
            'processing_charge_enabled' => 'boolean',
            'live_payout_enabled' => 'boolean',
            'sale_eligibility_rule' => 'array',
            'qualification_period' => QualificationPeriod::class,
            'self_target_mode' => SelfTargetMode::class,
            'approved_at' => 'datetime',
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function configurationStatus(): string
    {
        if (! $this->live_payout_enabled || $this->qualification_period === null || $this->self_target_mode === null) {
            return 'NEEDS_CONFIGURATION';
        }

        return 'CONFIGURED_LIVE';
    }
}
