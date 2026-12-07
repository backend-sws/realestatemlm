<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;

class ChangeSponsorRequest extends BaseFormRequest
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
            'associate_id' => ['required', 'integer', 'exists:associates,id'],
            'new_sponsor_id' => ['nullable', 'integer', 'exists:associates,id'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
