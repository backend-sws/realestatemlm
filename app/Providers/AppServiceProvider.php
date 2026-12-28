<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\CompanySettings;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function (\Illuminate\View\View $view): void {
            if (array_key_exists('siteBrand', $view->getData())) {
                return;
            }

            $brand = $this->resolveSiteBrand();
            $view->with('siteBrand', $brand);
        });
    }

    /**
     * @return array{
     *     name: string,
     *     initials: string,
     *     tagline: string,
     *     phone: ?string,
     *     email: ?string,
     *     address: ?string,
     *     hours: string,
     *     logo_url: ?string,
     *     favicon_url: ?string,
     *     social_links: array<string, string>,
     * }
     */
    private function resolveSiteBrand(): array
    {
        $fallbackName = (string) config('app.name', 'RealEstate MLM');
        $default = [
            'name' => $fallbackName,
            'initials' => $this->buildInitials($fallbackName),
            'tagline' => 'Plots & Associate Partners',
            'phone' => null,
            'email' => null,
            'address' => null,
            'hours' => 'Mon–Sat, 10:00 AM – 6:30 PM IST',
            'logo_url' => null,
            'favicon_url' => null,
            'social_links' => [],
        ];

        try {
            if (! Schema::hasTable('company_settings')) {
                return $default;
            }

            $settings = CompanySettings::query()->latest('policy_version')->first();
            if ($settings === null) {
                return $default;
            }

            $name = filled($settings->company_name) ? (string) $settings->company_name : $fallbackName;
            $version = $settings->updated_at?->timestamp ?? 1;

            return [
                'name' => $name,
                'initials' => $this->buildInitials($name),
                'tagline' => filled($settings->brand_tagline) ? (string) $settings->brand_tagline : 'Plots & Associate Partners',
                'phone' => filled($settings->support_phone) ? (string) $settings->support_phone : null,
                'email' => filled($settings->support_email) ? (string) $settings->support_email : null,
                'address' => filled($settings->office_address) ? (string) $settings->office_address : null,
                'hours' => filled($settings->advisory_hours) ? (string) $settings->advisory_hours : 'Mon–Sat, 10:00 AM – 6:30 PM IST',
                'logo_url' => ! empty($settings->logo_path) ? route('brand.asset', ['type' => 'logo', 'v' => $version]) : null,
                'favicon_url' => ! empty($settings->favicon_path) ? route('brand.asset', ['type' => 'favicon', 'v' => $version]) : null,
                'social_links' => $settings->resolvedSocialLinks(),
            ];
        } catch (Throwable) {
            return $default;
        }
    }

    private function buildInitials(string $name): string
    {
        $parts = array_values(array_filter(explode(' ', trim($name))));
        if ($parts === []) {
            return 'RE';
        }

        $initials = collect($parts)
            ->take(2)
            ->map(static fn (string $part): string => strtoupper(substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'RE';
    }
}
