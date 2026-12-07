<?php

declare(strict_types=1);

namespace App\Http\Requests;

class LandingInquiryRequest extends BaseFormRequest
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
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^(\+91[\-\s]?)?[0]?[6-9]\d{9}$/'],
            'preferred_area' => ['required', 'string', 'max:100'],
            'inquiry_type' => ['required', 'string', 'in:site_visit,plot_pricing,associate_onboarding'],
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
            'privacy_accepted.accepted' => 'Please accept the Privacy Policy before submitting your request.',
        ];
    }
}
