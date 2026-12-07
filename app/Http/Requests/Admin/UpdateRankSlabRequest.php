<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;

class UpdateRankSlabRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:64'],
            'group_business_min' => ['required', 'numeric', 'min:0'],
            'group_business_max' => ['required', 'numeric', 'gt:group_business_min'],
            'commission_rate' => ['required', 'numeric', 'min:1', 'max:18'],
            'self_business_target' => ['required', 'numeric', 'min:0'],
            'reward_name' => ['nullable', 'string', 'max:100'],
            'reward_value' => ['nullable', 'numeric', 'min:0'],
            'is_draft' => ['nullable', 'boolean'],
            'enabled' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
