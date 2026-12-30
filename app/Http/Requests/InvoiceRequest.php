<?php

namespace App\Http\Requests;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class InvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $includeTax = $this->boolean('include_tax');

        $this->merge([
            'include_tax' => $includeTax,
            'tax_rate' => $includeTax ? $this->input('tax_rate') : 0,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $invoice = $this->route('invoice');
        $invoiceId = $invoice instanceof Invoice ? $invoice->id : null;
        $currencies = array_keys(config('invoice.currencies'));

        return [
            'invoice_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('invoices', 'invoice_number')->ignore($invoiceId),
            ],
            'invoice_date' => ['required', 'date', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'currency' => ['required', 'string', Rule::in($currencies)],
            'status' => ['required', Rule::enum(InvoiceStatus::class)],
            'seller_name' => ['required', 'string', 'max:255'],
            'seller_npwp' => ['nullable', 'string', 'max:64'],
            'seller_address' => ['nullable', 'string', 'max:2000'],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_npwp' => ['nullable', 'string', 'max:64'],
            'buyer_address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'payment_terms' => ['nullable', 'string', 'max:255'],
            'include_tax' => ['required', 'boolean'],
            'tax_rate' => ['required_if:include_tax,true', 'nullable', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $maxDecimal = 9999999999999.99;
                $currency = (string) $this->input('currency', 'IDR');
                $precision = $currency === 'USD' ? 2 : 0;
                $items = (array) $this->input('items', []);
                $subtotal = 0.0;

                foreach ($items as $index => $item) {
                    $qty = round(max(0, (float) ($item['quantity'] ?? 0)), 2);
                    $price = round(max(0, (float) ($item['unit_price'] ?? 0)), 2);
                    $lineTotal = round($qty * $price, $precision);

                    if (! is_finite($lineTotal) || $lineTotal > $maxDecimal) {
                        $validator->errors()->add(
                            "items.{$index}.unit_price",
                            'Jumlah baris melebihi batas maksimum nominal yang dapat disimpan.'
                        );

                        return;
                    }

                    $subtotal += $lineTotal;
                }

                $subtotal = round($subtotal, $precision);
                $includeTax = $this->boolean('include_tax');
                $taxRate = $includeTax ? round(min(100, max(0, (float) $this->input('tax_rate', 0))), 2) : 0.0;
                $taxAmount = $includeTax ? round($subtotal * $taxRate / 100, $precision) : 0.0;
                $totalAmount = round($subtotal + $taxAmount, $precision);

                if (! is_finite($subtotal) || ! is_finite($totalAmount) || $subtotal > $maxDecimal || $totalAmount > $maxDecimal) {
                    $validator->errors()->add(
                        'items',
                        'Total tagihan melebihi batas maksimum nominal yang dapat disimpan.'
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Minimal tambahkan 1 item jasa atau pekerjaan.',
            'items.min' => 'Minimal tambahkan 1 item jasa atau pekerjaan.',
            'tax_rate.required_if' => 'Tarif PPN wajib diisi saat PPN diaktifkan.',
        ];
    }
}
