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
    'social_links',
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
    'id_formats',
    'sidebar_theme',
    'bank_accounts',
    'rank_snapshot_timing',
    'payout_cycle',
    'min_payout_threshold',
    'processing_charge_enabled',
    'live_payout_enabled',
    'show_legacy_business_fields',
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
            'show_legacy_business_fields' => 'boolean',
            'sale_eligibility_rule' => 'array',
            'id_formats' => 'array',
            'sidebar_theme' => 'array',
            'bank_accounts' => 'array',
            'social_links' => 'array',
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

    /**
     * @return array<string, array{name: string, bg_start: string, bg_end: string, accent: string, text_mode: string}>
     */
    public static function sidebarPresets(): array
    {
        return [
            'ocean_blue' => [
                'name' => 'Ocean Slate Blue',
                'bg_start' => '#1e3a5f',
                'bg_end' => '#162d4a',
                'accent' => '#10b981',
                'text_mode' => 'dark',
            ],
            'emerald_forest' => [
                'name' => 'Emerald Forest',
                'bg_start' => '#065f46',
                'bg_end' => '#064e3b',
                'accent' => '#EC7308',
                'text_mode' => 'dark',
            ],
            'royal_indigo' => [
                'name' => 'Royal Indigo',
                'bg_start' => '#312e81',
                'bg_end' => '#1e1b4b',
                'accent' => '#38bdf8',
                'text_mode' => 'dark',
            ],
            'soft_mint' => [
                'name' => 'Soft Mint Light',
                'bg_start' => '#f0fdf4',
                'bg_end' => '#dcfce7',
                'accent' => '#034F2F',
                'text_mode' => 'light',
            ],
            'clean_slate' => [
                'name' => 'Clean Slate Light',
                'bg_start' => '#f8fafc',
                'bg_end' => '#f1f5f9',
                'accent' => '#034F2F',
                'text_mode' => 'light',
            ],
            'warm_teal' => [
                'name' => 'Teal Horizon',
                'bg_start' => '#115e59',
                'bg_end' => '#134e4a',
                'accent' => '#f59e0b',
                'text_mode' => 'dark',
            ],
        ];
    }

    /**
     * @return array{preset: string, bg_start: string, bg_end: string, accent: string, text_mode: string}
     */
    public function resolvedSidebarTheme(): array
    {
        $presets = self::sidebarPresets();
        $default = $presets['ocean_blue'];
        $saved = is_array($this->sidebar_theme) ? $this->sidebar_theme : [];

        return [
            'preset' => (string) ($saved['preset'] ?? 'ocean_blue'),
            'bg_start' => (string) ($saved['bg_start'] ?? $default['bg_start']),
            'bg_end' => (string) ($saved['bg_end'] ?? $default['bg_end']),
            'accent' => (string) ($saved['accent'] ?? $default['accent']),
            'text_mode' => in_array(($saved['text_mode'] ?? ''), ['dark', 'light'], true)
                ? (string) $saved['text_mode']
                : $default['text_mode'],
        ];
    }

    /**
     * Format configured company bank accounts for booking / payment dropdowns.
     *
     * @return array<int, string>
     */
    public function resolvedBankLabels(): array
    {
        $accounts = is_array($this->bank_accounts) ? $this->bank_accounts : [];

        return collect($accounts)
            ->filter(fn (mixed $row): bool => is_array($row) && trim((string) ($row['bank_name'] ?? '')) !== '')
            ->map(function (array $row): string {
                $name = trim((string) $row['bank_name']);
                $accNo = trim((string) ($row['account_number'] ?? ''));
                $ifsc = strtoupper(trim((string) ($row['ifsc_code'] ?? '')));
                $branch = trim((string) ($row['branch_name'] ?? ''));

                $parts = [$name];
                if ($accNo !== '') {
                    $parts[] = 'A/c '.$accNo;
                }
                if ($ifsc !== '') {
                    $parts[] = 'IFSC: '.$ifsc;
                }
                if ($branch !== '') {
                    $parts[] = $branch;
                }

                return implode(' — ', $parts);
            })
            ->values()
            ->all();
    }

    /**
     * Supported footer social media platforms managed via Admin Branding settings.
     *
     * @return array<string, array{label: string, placeholder: string}>
     */
    public static function socialPlatforms(): array
    {
        return [
            'facebook' => [
                'label' => 'Facebook',
                'placeholder' => 'https://facebook.com/yourpage',
            ],
            'instagram' => [
                'label' => 'Instagram',
                'placeholder' => 'https://instagram.com/yourhandle',
            ],
            'youtube' => [
                'label' => 'YouTube',
                'placeholder' => 'https://youtube.com/@yourchannel',
            ],
            'linkedin' => [
                'label' => 'LinkedIn',
                'placeholder' => 'https://linkedin.com/company/yourcompany',
            ],
            'twitter' => [
                'label' => 'X (Twitter)',
                'placeholder' => 'https://x.com/yourhandle',
            ],
            'whatsapp' => [
                'label' => 'WhatsApp',
                'placeholder' => 'https://wa.me/919876543210',
            ],
        ];
    }

    /**
     * Normalize and return only configured, safe http/https social links for public footer display.
     *
     * @return array<string, string>
     */
    public function resolvedSocialLinks(): array
    {
        $saved = is_array($this->social_links) ? $this->social_links : [];
        $resolved = [];

        foreach (array_keys(self::socialPlatforms()) as $platform) {
            $raw = trim((string) ($saved[$platform] ?? ''));
            if ($raw === '') {
                continue;
            }

            if (! preg_match('/^https?:\/\//i', $raw)) {
                $raw = 'https://'.ltrim($raw, '/');
            }

            $scheme = strtolower((string) parse_url($raw, PHP_URL_SCHEME));
            if (in_array($scheme, ['http', 'https'], true) && filter_var($raw, FILTER_VALIDATE_URL) !== false) {
                $resolved[$platform] = $raw;
            }
        }

        return $resolved;
    }
}
