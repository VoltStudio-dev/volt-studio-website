<?php

namespace App\Http\Requests;

use App\Models\DemoOrder;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends LocalizedFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:demo_customers,id'],
            'status' => ['required', Rule::in(array_keys(DemoOrder::STATUS_FLOW))],
            'order_date' => ['required', 'date'],
            'planned_delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:30'],
            'items.*.product_id' => ['required', 'integer', 'distinct', 'exists:demo_products,id,active,1'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }
}
