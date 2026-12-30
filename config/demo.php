<?php

return [
    'enabled' => env('DEMO_ENABLED', true),
    'reset_enabled' => env('DEMO_RESET_ENABLED', true),
    'currency' => 'KM',
    'throttle_writes' => 60,
    'throttle_reset' => 5,
];
