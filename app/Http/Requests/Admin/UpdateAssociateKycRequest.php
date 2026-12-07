<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\KycStatus;
use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rule;

class UpdateAssociateKycRequest extends BaseFormRequest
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
            'kyc_status' => ['required', Rule::enum(KycStatus::class)],
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}$/'],
            'bank_account_number' => ['nullable', 'string', 'min:6', 'max:24'],
            'ifsc_code' => ['nullable', 'string', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'status' => ['required', 'string', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
