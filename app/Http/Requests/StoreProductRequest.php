<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class StoreProductRequest extends LocalizedFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'sku' => ['required', 'string', 'max:40', Rule::unique('demo_products', 'sku')->ignore($product)],
            'name' => ['required', 'string', 'max:180'],
            'category' => ['required', Rule::in(['electrical', 'refrigeration', 'hvac', 'metalwork', 'consumables'])],
            'unit' => ['required', 'string', 'max:20'],
            'unit_price_bam' => ['required', 'numeric', 'min:0', 'max:999999'],
            'unit_cost_bam' => ['required', 'numeric', 'min:0', 'max:999999'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'reorder_level' => ['required', 'integer', 'min:0', 'max:100000'],
            'active' => ['boolean'],
        ];
    }
}
