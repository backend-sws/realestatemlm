<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;
use App\Traits\NormalizesContact;

class StoreLeadRequest extends BaseFormRequest
{
    use NormalizesContact;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if ($this->filled('mobile')) {
            $normalized = $this->normalizeMobile((string) $this->input('mobile'));
            if ($normalized !== null) {
                $this->merge(['mobile' => $normalized]);
            }
        }
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'source' => ['required', 'string', 'max:64'],
            'interested_project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'interested_plot_id' => ['nullable', 'integer', 'exists:plots,id'],
            'owner_associate_id' => ['nullable', 'integer', 'exists:associates,id'],
            'consent_given' => ['accepted'],
        ];
    }
}
