<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemoProduct extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'sku',
        'name',
        'category',
        'unit',
        'unit_price_bam',
        'unit_cost_bam',
        'stock_quantity',
        'reorder_level',
        'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'unit_price_bam' => 'decimal:2',
            'unit_cost_bam' => 'decimal:2',
            'stock_quantity' => 'integer',
            'reorder_level' => 'integer',
        ];
    }

    /** @return HasMany<DemoOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(DemoOrderItem::class, 'product_id');
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->reorder_level;
    }
}
