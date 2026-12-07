<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\RankSlab;
use Illuminate\Database\Seeder;

class RankSlabSeeder extends Seeder
{
    public function run(): void
    {
        // Reference RSC slabs seeded strictly as DRAFT until explicit owner approval (V1 cap: 18%).
        $slabs = [
            ['level' => 1, 'code' => 'RANK-1', 'name' => 'Associate', 'min' => 0, 'max' => 600000, 'rate' => 5.00, 'self' => 600000, 'reward' => 'Mobile Phone', 'reward_value' => 5000],
            ['level' => 2, 'code' => 'RANK-2', 'name' => 'Senior Associate', 'min' => 600000, 'max' => 3000000, 'rate' => 7.00, 'self' => 1000000, 'reward' => 'Refrigerator', 'reward_value' => 21000],
            ['level' => 3, 'code' => 'RANK-3', 'name' => 'Team Leader', 'min' => 3000000, 'max' => 6000000, 'rate' => 9.00, 'self' => 2000000, 'reward' => 'Scooty', 'reward_value' => 41000],
            ['level' => 4, 'code' => 'RANK-4', 'name' => 'Assistant Manager', 'min' => 6000000, 'max' => 12000000, 'rate' => 11.00, 'self' => 3500000, 'reward' => 'i10', 'reward_value' => 200000],
            ['level' => 5, 'code' => 'RANK-5', 'name' => 'Manager', 'min' => 12000000, 'max' => 60000000, 'rate' => 13.00, 'self' => 7500000, 'reward' => 'XUV300', 'reward_value' => 400000],
            ['level' => 6, 'code' => 'RANK-6', 'name' => 'Senior Manager', 'min' => 60000000, 'max' => 120000000, 'rate' => 14.00, 'self' => 15000000, 'reward' => 'Nexon', 'reward_value' => 600000],
            ['level' => 7, 'code' => 'RANK-7', 'name' => 'Zonal Manager', 'min' => 120000000, 'max' => 260000000, 'rate' => 15.00, 'self' => 25000000, 'reward' => 'XUV700', 'reward_value' => 1200000],
            ['level' => 8, 'code' => 'RANK-8', 'name' => 'Regional Head', 'min' => 260000000, 'max' => 510000000, 'rate' => 16.00, 'self' => 35000000, 'reward' => 'Fortuner', 'reward_value' => 2500000],
            ['level' => 9, 'code' => 'RANK-9', 'name' => 'Director', 'min' => 510000000, 'max' => 1010000000, 'rate' => 17.00, 'self' => 75000000, 'reward' => 'BMW', 'reward_value' => 4000000],
            ['level' => 10, 'code' => 'RANK-10', 'name' => 'Crown Director', 'min' => 1010000000, 'max' => 5010000000, 'rate' => 18.00, 'self' => 150000000, 'reward' => 'Defender', 'reward_value' => 7500000],
        ];

        foreach ($slabs as $slab) {
            RankSlab::query()->updateOrCreate(
                ['policy_version' => 1, 'rank_level' => $slab['level']],
                [
                    'rank_code' => $slab['code'],
                    'name' => $slab['name'],
                    'group_business_min' => $slab['min'],
                    'group_business_max' => $slab['max'],
                    'commission_rate' => $slab['rate'],
                    'self_business_target' => $slab['self'],
                    'reward_name' => $slab['reward'],
                    'reward_value' => $slab['reward_value'],
                    'is_draft' => true,
                    'enabled' => false,
                ]
            );
        }
    }
}
