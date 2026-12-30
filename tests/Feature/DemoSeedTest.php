<?php

use App\Models\DemoOrder;
use App\Services\DemoAnalytics;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

it('seeds a deterministic fictional dataset with exact counts', function (): void {
    $this->seed(DemoSeeder::class);

    expect(DB::table('demo_customers')->count())->toBe(12)
        ->and(DB::table('demo_products')->count())->toBe(18)
        ->and(DB::table('demo_orders')->count())->toBe(54)
        ->and(DB::table('demo_order_items')->count())->toBeGreaterThan(54)
        ->and(DB::table('demo_expenses')->count())->toBe(24);

    foreach (DB::table('demo_customers')->get() as $customer) {
        expect($customer->email)->toEndWith('@example.test')
            ->and($customer->phone)->toStartWith('+387 00');
    }

    $statuses = DB::table('demo_orders')->distinct()->pluck('status')->all();
    foreach (array_keys(DemoOrder::STATUS_FLOW) as $status) {
        expect($statuses)->toContain($status);
    }

    expect(DB::table('demo_products')->whereColumn('stock_quantity', '<=', 'reorder_level')->count())->toBe(3);
});

it('computes recognized revenue and monthly series from SQL aggregates', function (): void {
    $this->seed(DemoSeeder::class);

    $start = now()->startOfMonth()->subMonths(5)->toDateString();
    $end = now()->endOfMonth()->toDateString();

    $manualRevenue = (float) DB::table('demo_order_items as oi')
        ->join('demo_orders as o', 'o.id', '=', 'oi.order_id')
        ->whereBetween('o.order_date', [$start, $end])
        ->whereIn('o.status', DemoOrder::RECOGNIZED_STATUSES)
        ->sum(DB::raw('oi.quantity * oi.unit_price_bam'));

    $analytics = app(DemoAnalytics::class);
    $kpis = $analytics->kpis(6);
    $series = $analytics->monthlySeries(6);

    expect($kpis['recognized_revenue_bam'])->toBeGreaterThan(0)
        ->and(round($kpis['recognized_revenue_bam'], 2))->toBe(round($manualRevenue, 2))
        ->and($series)->toHaveCount(6)
        ->and(array_column($series, 'month'))->toContain(now()->format('Y-m'))
        ->and(round(array_sum(array_column($series, 'revenue')), 2))->toBe(round($manualRevenue, 2));
});
