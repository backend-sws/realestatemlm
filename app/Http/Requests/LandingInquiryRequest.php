<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class LandingInquiryRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^(\+91[\-\s]?)?[0]?[6-9]\d{9}$/'],
            'preferred_area' => [
                'required',
                'string',
                'max:120',
                Rule::exists('plot_corridors', 'name')->where('is_active', true),
            ],
            'plot_dimension' => [
                'nullable',
                'string',
                'max:120',
                Rule::exists('landing_form_options', 'value')
                    ->where('group_key', 'plot_dimension')
                    ->where('is_active', true),
            ],
            'inquiry_type' => [
                'required',
                'string',
                'max:64',
                Rule::exists('landing_form_options', 'value')
                    ->where('group_key', 'inquiry_type')
                    ->where('is_active', true),
            ],
            'privacy_accepted' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mobile.regex' => 'Please enter a valid 10-digit Indian mobile number.',
            'preferred_area.exists' => 'Please select an active plot corridor from the list.',
            'inquiry_type.exists' => 'Please select a valid inquiry type.',
            'privacy_accepted.accepted' => 'Please accept the Privacy Policy before submitting your request.',
        ];
    }
}
