<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;

class StoreBookingRequest extends BaseFormRequest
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
            'customer_lead_id' => ['required', 'integer', 'exists:leads,id'],
            'plot_id' => ['required', 'integer', 'exists:plots,id'],
            'seller_associate_id' => ['required', 'integer', 'exists:associates,id'],
            'agreed_price' => ['required', 'numeric', 'min:1'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'token_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_mode' => ['nullable', 'string', 'in:BANK_TRANSFER,UPI,CHEQUE,CASH'],
            'bank_reference' => ['nullable', 'string', 'max:100'],
            'payment_terms' => ['nullable', 'string', 'max:500'],
        ];
    }
}
