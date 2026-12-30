<?php

use App\Models\DemoOrder;
use App\Models\DemoProduct;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;

it('restores seeded orders and product stock after a reset request', function (): void {
    $this->seed(DemoSeeder::class);

    $initialCounts = [
        'customers' => DB::table('demo_customers')->count(),
        'products' => DB::table('demo_products')->count(),
        'orders' => DB::table('demo_orders')->count(),
        'items' => DB::table('demo_order_items')->count(),
        'expenses' => DB::table('demo_expenses')->count(),
    ];
    $initialStock = DemoProduct::firstOrFail()->stock_quantity;
    $initialStatus = DemoOrder::firstOrFail()->status;

    DemoOrder::firstOrFail()->delete();
    DemoProduct::firstOrFail()->update(['stock_quantity' => 999]);

    $this->post('/demos/reset')
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.common.reset_done'));

    expect(DB::table('demo_customers')->count())->toBe($initialCounts['customers'])
        ->and(DB::table('demo_products')->count())->toBe($initialCounts['products'])
        ->and(DB::table('demo_orders')->count())->toBe($initialCounts['orders'])
        ->and(DB::table('demo_order_items')->count())->toBe($initialCounts['items'])
        ->and(DB::table('demo_expenses')->count())->toBe($initialCounts['expenses'])
        ->and(DemoProduct::firstOrFail()->stock_quantity)->toBe($initialStock)
        ->and(DemoOrder::firstOrFail()->status)->toBe($initialStatus);
});

it('refuses to reset when resets are disabled even if demo writes are enabled', function (): void {
    $this->seed(DemoSeeder::class);

    config()->set('demo.enabled', true);
    config()->set('demo.reset_enabled', false);

    $order = DemoOrder::firstOrFail();
    $order->delete();
    DemoProduct::firstOrFail()->update(['stock_quantity' => 999]);

    $this->post('/demos/reset')
        ->assertRedirect()
        ->assertSessionHasErrors(['demo' => __('messages.common.demo_disabled')]);

    $this->assertDatabaseMissing('demo_orders', ['id' => $order->id]);
    expect(DemoProduct::firstOrFail()->stock_quantity)->toBe(999);
});

it('gates demo writes when demo.enabled is false', function (): void {
    $this->seed(DemoSeeder::class);

    config()->set('demo.enabled', false);

    $product = DemoProduct::firstOrFail();

    $this->patchJson('/demos/products/'.$product->id.'/stock', ['stock_quantity' => 1])
        ->assertForbidden()
        ->assertJsonPath('message', __('messages.common.demo_disabled'));

    expect($product->fresh()->stock_quantity)->not->toBe(1);
});
