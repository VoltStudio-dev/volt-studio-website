<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoExpense extends Model
{
    /** @var list<string> */
    protected $fillable = ['expense_date', 'category', 'title', 'amount_bam'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'amount_bam' => 'decimal:2',
        ];
    }
}
