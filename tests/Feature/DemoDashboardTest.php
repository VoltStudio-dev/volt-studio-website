<?php

use App\Models\DemoOrder;
use App\Services\DemoAnalytics;
use Database\Seeders\DemoSeeder;

beforeEach(function (): void {
    $this->seed(DemoSeeder::class);
});

it('renders dashboard props in both locales with noindex on subpages', function (): void {
    foreach (['/demos/dashboard', '/en/demos/dashboard'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertInertia(fn ($page): mixed => $page
                ->component('Demos/Dashboard/Index')
                ->has('kpis')
                ->has('formattedKpis')
                ->has('series', 6)
                ->has('statusBreakdown', 6)
                ->has('topProducts')
                ->has('topCustomers')
                ->has('recentOrders')
                ->has('lowStockProducts')
                ->etc(),
            );
    }
});

it('increases recognized revenue when a completed order is created', function (): void {
    $analytics = app(DemoAnalytics::class);
    $before = $analytics->kpis(6);
    $product = \App\Models\DemoProduct::where('active', true)->firstOrFail();

    $this->post('/demos/orders', [
        'customer_id' => \App\Models\DemoCustomer::firstOrFail()->id,
        'status' => 'completed',
        'order_date' => now()->toDateString(),
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ])->assertRedirect();

    $after = $analytics->kpis(6);

    expect(round($after['recognized_revenue_bam'] - $before['recognized_revenue_bam'], 2))
        ->toBe(round(2 * (float) $product->unit_price_bam, 2))
        ->and($after['orders_count'])->toBe($before['orders_count'] + 1);
});

it('validates the months window and keeps dashboard and reports coherent', function (): void {
    $this->get('/demos/dashboard?months=3')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('series', 3)->etc());

    $this->get('/demos/dashboard?months=99')
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('months', 6)->has('series', 6)->etc());

    $dashProps = $this->get('/demos/dashboard?months=12')->assertOk()->inertiaProps();
    $reportProps = $this->get('/demos/reports?months=12')->assertOk()->inertiaProps();

    expect($dashProps['series'])->toBe($reportProps['series'])
        ->and($dashProps['kpis']['recognized_revenue_bam'])->toBe($reportProps['kpis']['recognized_revenue_bam'])
        ->and($dashProps['statusBreakdown'])->toBe($reportProps['statusBreakdown']);
});

it('sets noindex on every demo CRUD and report page', function (): void {
    $order = DemoOrder::firstOrFail();

    foreach ([
        '/demos/orders',
        '/demos/orders/'.$order->id,
        '/demos/customers',
        '/demos/products',
        '/demos/reports',
    ] as $path) {
        $this->get($path)->assertOk()->assertSee('noindex, follow', false);
    }
});
