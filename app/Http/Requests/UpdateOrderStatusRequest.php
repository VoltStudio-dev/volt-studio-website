<?php

namespace App\Http\Requests;

use App\Models\DemoOrder;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends LocalizedFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var DemoOrder $order */
        $order = $this->route('order');

        return [
            'status' => ['required', Rule::in(DemoOrder::STATUS_FLOW[$order->status] ?? [])],
        ];
    }

    /** @return array<string, mixed> */
    public function messages(): array
    {
        /** @var DemoOrder $order */
        $order = $this->route('order');

        return [
            ...parent::messages(),
            'status.in' => __('messages.demo.orders.invalid_transition', [
                'from' => __('messages.demo.statuses.'.$order->status),
                'to' => (string) $this->input('status'),
            ]),
        ];
    }
}
