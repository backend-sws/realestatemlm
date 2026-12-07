<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;

class StorePlotRequest extends BaseFormRequest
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
            'plot_number' => ['required', 'string', 'max:32'],
            'area' => ['required', 'numeric', 'min:1'],
            'unit' => ['required', 'string', 'max:24'],
            'facing' => ['nullable', 'string', 'max:32'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'premium_discount' => ['nullable', 'numeric'],
        ];
    }
}
