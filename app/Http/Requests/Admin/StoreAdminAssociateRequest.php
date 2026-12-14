<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;
use Illuminate\Validation\Rules\Password;

class StoreAdminAssociateRequest extends BaseFormRequest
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
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^(\+91[\-\s]?)?[0]?[6-9]\d{9}$/', 'unique:users,mobile'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'sponsor_code' => ['required', 'string', 'max:32'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'rank_slab_id' => ['nullable', 'integer', 'exists:rank_slabs,id'],
            'father_husband_name' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other'],
            'religion' => ['nullable', 'string', 'max:60'],
            'caste' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'pincode' => ['nullable', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'date_of_birth' => ['nullable', 'date'],
            'pan_number' => ['required', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}$/'],
            'aadhar_number' => ['nullable', 'string', 'max:20'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'nominee_relation' => ['nullable', 'string', 'max:80'],
            'legacy_self_business' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'legacy_group_business' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'reward_starting_rank_level' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }
}
