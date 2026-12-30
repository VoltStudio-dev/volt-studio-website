<?php

namespace App\Console\Commands;

use App\Services\DemoResetService;
use Illuminate\Console\Command;

class DemoResetCommand extends Command
{
    protected $signature = 'demo:reset';

    protected $description = 'Restore the demo dataset to its initial seeded state';

    public function handle(DemoResetService $service): int
    {
        $service->reset();
        $this->info('Demo data reset.');

        return self::SUCCESS;
    }
}
