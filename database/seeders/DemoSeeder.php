<?php

namespace Database\Seeders;

use App\Services\DemoResetService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        app(DemoResetService::class)->reset();
    }
}
