<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'seller_name' => ['nullable', 'string', 'max:255'],
            'seller_npwp' => ['nullable', 'string', 'max:64'],
            'seller_address' => ['nullable', 'string', 'max:2000'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'default_currency' => ['required', 'string', Rule::in(array_keys(config('invoice.currencies')))],
            'default_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
