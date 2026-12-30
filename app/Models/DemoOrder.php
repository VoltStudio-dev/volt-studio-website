<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemoOrder extends Model
{
    public const STATUS_FLOW = [
        'new' => ['confirmed', 'cancelled'],
        'confirmed' => ['in_progress', 'cancelled'],
        'in_progress' => ['shipped', 'cancelled'],
        'shipped' => ['completed'],
        'completed' => [],
        'cancelled' => [],
    ];

    public const RECOGNIZED_STATUSES = ['shipped', 'completed'];

    /** @var list<string> */
    protected $fillable = [
        'order_number',
        'customer_id',
        'status',
        'order_date',
        'planned_delivery_date',
        'notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'planned_delivery_date' => 'date',
        ];
    }

    /** @return BelongsTo<DemoCustomer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(DemoCustomer::class, 'customer_id');
    }

    /** @return HasMany<DemoOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(DemoOrderItem::class, 'order_id')->with('product');
    }

    /** @return BelongsToMany<DemoProduct, $this> */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(DemoProduct::class, 'demo_order_items', 'order_id', 'product_id')
            ->withPivot(['quantity', 'unit_price_bam']);
    }

    public function getTotalBamAttribute(): float
    {
        return (float) $this->items->sum(fn (DemoOrderItem $item): float => $item->line_total_bam);
    }
}
