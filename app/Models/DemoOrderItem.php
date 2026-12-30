<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DemoOrderItem extends Model
{
    /** @var list<string> */
    protected $fillable = ['order_id', 'product_id', 'quantity', 'unit_price_bam'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'unit_price_bam' => 'decimal:2',
            'quantity' => 'integer',
        ];
    }

    /** @return BelongsTo<DemoOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(DemoOrder::class, 'order_id');
    }

    /** @return BelongsTo<DemoProduct, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(DemoProduct::class, 'product_id');
    }

    public function getLineTotalBamAttribute(): float
    {
        return round((float) $this->quantity * (float) $this->unit_price_bam, 2);
    }
}
