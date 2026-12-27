<?php

namespace App\Http\Requests;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManage();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'discount_cents' => Money::parse($this->input('discount')),
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'discount_cents' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $subtotal = 0;

            foreach ($this->input('items', []) as $item) {
                $subtotal += (int) ($item['quantity'] ?? 0) * Money::parse($item['unit_price'] ?? 0);
            }

            if ($this->input('discount_cents') > $subtotal) {
                $validator->errors()->add('discount', 'The discount cannot be larger than the invoice subtotal.');
            }
        });
    }

    public function items(): array
    {
        return collect($this->input('items', []))
            ->map(fn (array $item) => [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'unit_price_cents' => Money::parse($item['unit_price']),
            ])
            ->values()
            ->all();
    }

    public function invoiceData(): array
    {
        return [
            'customer_id' => (int) $this->input('customer_id'),
            'issue_date' => $this->input('issue_date'),
            'due_date' => $this->input('due_date') ?: null,
            'discount_cents' => (int) $this->input('discount_cents'),
            'notes' => $this->input('notes'),
            'items' => $this->items(),
        ];
    }
}
