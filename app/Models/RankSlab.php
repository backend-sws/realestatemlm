<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'policy_version',
    'rank_level',
    'rank_code',
    'name',
    'group_business_min',
    'group_business_max',
    'commission_rate',
    'self_business_target',
    'reward_name',
    'reward_value',
    'is_draft',
    'enabled',
    'effective_from',
    'effective_to',
])]
class RankSlab extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group_business_min' => 'decimal:2',
            'group_business_max' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'self_business_target' => 'decimal:2',
            'reward_value' => 'decimal:2',
            'is_draft' => 'boolean',
            'enabled' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }
}
