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
            'land_parcel_id' => ['nullable', 'integer', 'exists:land_parcels,id'],
            'plot_number' => ['required', 'string', 'max:32'],
            'block_sector' => ['nullable', 'string', 'max:32'],
            'area' => ['required', 'numeric', 'min:1'],
            'unit' => ['required', 'string', 'max:24'],
            'width_ft' => ['nullable', 'numeric', 'min:1'],
            'length_ft' => ['nullable', 'numeric', 'min:1'],
            'facing' => ['nullable', 'string', 'max:32'],
            'is_corner' => ['nullable', 'boolean'],
            'front_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'side_road_width_ft' => ['nullable', 'numeric', 'min:1'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'premium_discount' => ['nullable', 'numeric'],
        ];
    }
}
