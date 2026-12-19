<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CompanySettings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class CompanySettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaultLogoStoragePath = 'branding/default-company-logo.svg';
        $sourceLogoPath = public_path('images/company-logo.svg');

        if (File::exists($sourceLogoPath) && ! Storage::disk('local')->exists($defaultLogoStoragePath)) {
            Storage::disk('local')->put($defaultLogoStoragePath, File::get($sourceLogoPath));
        }

        $defaultAddress = "Deoghar Branch : Jasidih Link Road, Near AIIMS Corridor, Deoghar, Jharkhand - 814112\nHO : Plot No. 59, Bypass Road, Patna - 800020";
        $defaultPhone = '+91 98765 43210';
        $defaultEmail = 'support@realestate-network.in';

        $settings = CompanySettings::query()->firstOrCreate(
            ['policy_version' => 1],
            [
                'company_name' => 'RealEstate Associate Sales Network',
                'logo_path' => File::exists($sourceLogoPath) ? $defaultLogoStoragePath : null,
                'office_address' => $defaultAddress,
                'support_phone' => $defaultPhone,
                'support_email' => $defaultEmail,
                'currency' => 'INR',
                'timezone' => 'Asia/Kolkata',
                'max_commission_cap' => 25.00,
                'default_commission_rate' => 5.00,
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

        $updates = [];

        if (blank($settings->logo_path) && Storage::disk('local')->exists($defaultLogoStoragePath)) {
            $updates['logo_path'] = $defaultLogoStoragePath;
        }
        if (blank($settings->office_address) || str_contains((string) $settings->office_address, 'Bihar Sharif - 803101')) {
            $updates['office_address'] = $defaultAddress;
        }
        if (blank($settings->support_phone)) {
            $updates['support_phone'] = $defaultPhone;
        }
        if (blank($settings->support_email)) {
            $updates['support_email'] = $defaultEmail;
        }

        if ($updates !== []) {
            $settings->update($updates);
        }
    }
}
