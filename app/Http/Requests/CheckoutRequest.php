<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer'],
            'service_mode' => ['required', 'in:dine_in,takeaway,delivery'],
            'dining_table_id' => ['nullable', 'integer'],
            'customer_id' => ['nullable', 'integer'],
            'idempotency_key' => ['required', 'uuid'],
            'payment_method_id' => ['required', 'integer'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'promo_code' => ['nullable', 'string', 'max:100'],
            'manual_discount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01', 'max:999'],
            'items.*.modifier_ids' => ['nullable', 'array'],
            'items.*.modifier_ids.*' => ['integer'],
            'items.*.note' => ['nullable', 'string', 'max:160'],
        ];
    }
}
