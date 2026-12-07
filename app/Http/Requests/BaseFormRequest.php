<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

abstract class BaseFormRequest extends FormRequest
{
    /**
     * Trim scalar string inputs consistently before validation rules execute.
     */
    protected function prepareForValidation(): void
    {
        $sanitized = $this->trimInputs($this->all());
        $this->replace($sanitized);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function trimInputs(array $data): array
    {
        $skipKeys = ['password', 'password_confirmation', 'current_password'];

        foreach ($data as $key => $value) {
            if (in_array((string) $key, $skipKeys, true)) {
                continue;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                $data[$key] = $trimmed === '' ? null : $trimmed;
            } elseif (is_array($value)) {
                $data[$key] = $this->trimInputs($value);
            }
        }

        return $data;
    }
}
