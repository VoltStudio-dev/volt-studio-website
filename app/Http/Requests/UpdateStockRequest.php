<?php

namespace App\Http\Requests;

class UpdateStockRequest extends LocalizedFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
