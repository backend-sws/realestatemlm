<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseFormRequest;

class StoreBrokerageReceiptRequest extends BaseFormRequest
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
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'invoice_number' => ['required', 'string', 'max:48'],
            'gross_brokerage' => ['required', 'numeric', 'min:1'],
            'gst_tax_component' => ['nullable', 'numeric', 'min:0'],
            'external_broker_share' => ['nullable', 'numeric', 'min:0'],
            'cleared_amount' => ['nullable', 'numeric', 'min:1'],
            'cleared_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
