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
            'account_holder_name' => ['nullable', 'string', 'max:150'],
            'ifsc_code' => ['nullable', 'string', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'account_type' => ['nullable', 'string', 'in:Savings,Current'],
            'aadhar_number' => ['nullable', 'string', 'min:12', 'max:20'],
            'pan_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bank_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'aadhar_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'status' => ['required', 'string', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
