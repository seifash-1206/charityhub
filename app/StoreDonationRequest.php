<?php

namespace App;

use Illuminate\Foundation\Http\FormRequest;

class StoreDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'exists:campaigns,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:credit_card,debit_card,paypal,bank_transfer'],
            'idempotency_key' => ['nullable', 'string', 'unique:donations,idempotency_key'],
            'notes' => ['nullable', 'string', 'max:500'],
            'currency' => ['nullable', 'string', 'size:3'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'campaign_id.required' => 'Campaign is required',
            'campaign_id.exists' => 'Campaign not found',
            'amount.required' => 'Donation amount is required',
            'amount.min' => 'Minimum donation amount is 0.01',
            'payment_method.required' => 'Payment method is required',
            'idempotency_key.unique' => 'This donation has already been processed',
        ];
    }
}
