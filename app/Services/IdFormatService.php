<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CompanySettings;

class IdFormatService
{
    /**
     * @return array<string, array{label: string, prefix: string, mode: string, next_number: int, padding: int}>
     */
    public static function defaults(): array
    {
        return [
            'associate' => [
                'label' => 'Associate ID',
                'prefix' => 'RE-',
                'mode' => 'sequential',
                'next_number' => 1001,
                'padding' => 4,
            ],
            'referral' => [
                'label' => 'Referral / Sponsor Code',
                'prefix' => 'SPON-',
                'mode' => 'random',
                'next_number' => 1001,
                'padding' => 5,
            ],
            'project' => [
                'label' => 'Project Code',
                'prefix' => 'PRJ-',
                'mode' => 'sequential',
                'next_number' => 101,
                'padding' => 3,
            ],
            'booking' => [
                'label' => 'Booking Number',
                'prefix' => 'BK-',
                'mode' => 'sequential',
                'next_number' => 1001,
                'padding' => 4,
            ],
            'receipt' => [
                'label' => 'Payment Receipt No.',
                'prefix' => 'RCPT-',
                'mode' => 'sequential',
                'next_number' => 1001,
                'padding' => 4,
            ],
            'payout' => [
                'label' => 'Payout Batch Code',
                'prefix' => 'PB-',
                'mode' => 'sequential',
                'next_number' => 1001,
                'padding' => 4,
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, prefix: string, mode: string, next_number: int, padding: int}>
     */
    public function getMergedFormats(?CompanySettings $settings = null): array
    {
        $settings ??= CompanySettings::query()->latest('policy_version')->first();
        $saved = is_array($settings?->id_formats) ? $settings->id_formats : [];
        $defaults = self::defaults();

        foreach ($defaults as $key => $cfg) {
            if (isset($saved[$key]) && is_array($saved[$key])) {
                $defaults[$key] = [
                    'label' => $cfg['label'],
                    'prefix' => (string) ($saved[$key]['prefix'] ?? $cfg['prefix']),
                    'mode' => in_array(($saved[$key]['mode'] ?? ''), ['sequential', 'random'], true)
                        ? (string) $saved[$key]['mode']
                        : $cfg['mode'],
                    'next_number' => max(1, (int) ($saved[$key]['next_number'] ?? $cfg['next_number'])),
                    'padding' => max(1, min(10, (int) ($saved[$key]['padding'] ?? $cfg['padding']))),
                ];
            }
        }

        return $defaults;
    }

    /**
     * Generate a unique formatted ID/code for the given series type.
     */
    public function generate(string $type, callable $existsCheck): string
    {
        $settings = CompanySettings::query()->latest('policy_version')->first();
        $formats = $this->getMergedFormats($settings);
        $cfg = $formats[$type] ?? self::defaults()['associate'];

        $prefix = $cfg['prefix'];
        $padding = $cfg['padding'];

        if ($cfg['mode'] === 'random') {
            $min = (int) pow(10, max(0, $padding - 1));
            $max = (int) (pow(10, $padding) - 1);
            $attempts = 0;
            do {
                $attempts++;
                $num = random_int($min, max($min, $max));
                $candidate = $prefix.str_pad((string) $num, $padding, '0', STR_PAD_LEFT);
                if ($attempts > 50) {
                    $candidate = $prefix.strtoupper(substr(bin2hex(random_bytes(4)), 0, $padding + 2));
                }
            } while ($existsCheck($candidate));

            return $candidate;
        }

        $seq = $cfg['next_number'];
        do {
            $candidate = $prefix.str_pad((string) $seq, $padding, '0', STR_PAD_LEFT);
            $seq++;
        } while ($existsCheck($candidate));

        if ($settings !== null) {
            $updated = is_array($settings->id_formats) ? $settings->id_formats : [];
            $updated[$type] = array_merge($cfg, ['next_number' => $seq]);
            $settings->forceFill(['id_formats' => $updated])->save();
        }

        return $candidate;
    }
}
