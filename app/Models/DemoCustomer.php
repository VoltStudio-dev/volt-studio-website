<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemoCustomer extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'city', 'address', 'contact_person', 'email', 'phone'];

    /** @return HasMany<DemoOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(DemoOrder::class, 'customer_id');
    }
}
