<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactInquiry extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'email', 'phone', 'company', 'message', 'locale', 'ip_hash'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
