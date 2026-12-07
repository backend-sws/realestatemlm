<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CompanySettings;
use Illuminate\Database\Seeder;

class CompanySettingsSeeder extends Seeder
{
    public function run(): void
    {
        CompanySettings::query()->firstOrCreate(
            ['policy_version' => 1],
            [
                'company_name' => 'RealEstate Associate Sales Network',
                'currency' => 'INR',
                'timezone' => 'Asia/Kolkata',
                'max_commission_cap' => 18.00,
                'qualification_period' => null,
                'self_target_mode' => null,
                'entry_rank_enabled' => false,
                'commissionable_brokerage_rule' => 'NET_CLEARED_EXCLUDING_GST_AND_EXTERNAL',
                'sale_eligibility_rule' => [
                    'require_sale_verified' => true,
                    'require_full_payment' => true,
                    'require_registry' => false,
                    'require_cleared_brokerage' => true,
                ],
                'rank_snapshot_timing' => 'POST_CREDIT',
                'payout_cycle' => 'MONTHLY',
                'min_payout_threshold' => 500.00,
                'processing_charge_enabled' => false,
                'live_payout_enabled' => false,
            ]
        );
    }
}
