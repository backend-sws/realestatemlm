<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;

class StoreProjectRequest extends BaseFormRequest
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
            'project_code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'promoter_name' => ['nullable', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:200'],
            'map_pin' => ['nullable', 'string', 'max:255'],
            'rera_number' => ['nullable', 'string', 'max:100'],
            'rera_status' => ['required', 'string', 'in:PENDING_REVIEW,REGISTERED,EXEMPT_VERIFIED'],
            'status' => ['required', 'string', 'in:ACTIVE,UPCOMING,COMPLETED,INACTIVE'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_featured_on_landing' => ['nullable', 'boolean'],
            'cover_image_file' => ['nullable', 'image', 'max:4096'],
        ];
    }
}
