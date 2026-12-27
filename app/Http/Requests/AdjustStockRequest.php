<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->canManage();
    }

    public function rules(): array
    {
        return [
            'delta' => ['required', 'integer', 'not_in:0', 'between:-100000,100000'],
            'note' => ['required', 'string', 'min:4', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'delta.not_in' => 'An adjustment cannot be zero.',
            'note.required' => 'Say why the stock changed; the ledger is read by auditors.',
        ];
    }
}
