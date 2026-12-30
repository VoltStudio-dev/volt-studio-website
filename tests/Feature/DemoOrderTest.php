<?php

use App\Models\DemoCustomer;
use App\Models\DemoOrder;
use App\Models\DemoProduct;
use Database\Seeders\DemoSeeder;

beforeEach(function (): void {
    $this->seed(DemoSeeder::class);
});

it('filters orders by query, status, and customer', function (): void {
    $order = DemoOrder::first();
    $customer = DemoCustomer::findOrFail($order->customer_id);

    $this->get('/demos/orders?q='.urlencode($order->order_number))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Demos/Orders/Index')
            ->where('filters.q', $order->order_number)
            ->has('orders.data')
            ->etc(),
        );

    $this->get('/demos/orders?status=completed&customer_id='.$customer->id)
        ->assertOk()
        ->assertInertia(fn ($page): mixed => $page
            ->where('filters.status', 'completed')
            ->where('filters.customer_id', $customer->id)
            ->etc(),
        );
});

it('computes the filtered order summary with SQL aggregates', function (): void {
    $customer = DemoCustomer::whereHas('orders')->firstOrFail();

    $orders = DemoOrder::where('customer_id', $customer->id)->with('items')->get();
    $expectedTotal = round($orders->sum(
        fn (DemoOrder $order): float => $order->items->sum(fn ($item): float => $item->quantity * (float) $item->unit_price_bam),
    ), 2);

    $expectedByStatus = array_fill_keys(array_keys(DemoOrder::STATUS_FLOW), 0);
    foreach ($orders as $order) {
        $expectedByStatus[$order->status]++;
    }

    $response = $this->get('/demos/orders?customer_id='.$customer->id)->assertOk();

    $response->assertInertia(fn ($page) => $page
        ->component('Demos/Orders/Index')
        ->where('summary.count', $orders->count())
        ->where('summary.by_status', $expectedByStatus)
        ->etc(),
    );

    // Whole-number floats are serialized without a decimal part, so compare numerically.
    expect((float) $response->inertiaProps()['summary']['total_bam'])->toBe((float) $expectedTotal);
});

it('creates an order with snapshot prices and allowed validation', function (): void {
    $customer = DemoCustomer::first();
    $products = DemoProduct::where('active', true)->take(2)->get();

    $response = $this->post('/demos/orders', [
        'customer_id' => $customer->id,
        'status' => 'new',
        'order_date' => now()->toDateString(),
        'planned_delivery_date' => now()->addDays(5)->toDateString(),
        'notes' => 'Demo napomena',
        'items' => [
            ['product_id' => $products[0]->id, 'quantity' => 2],
            ['product_id' => $products[1]->id, 'quantity' => 3],
        ],
    ]);

    $order = DemoOrder::latest('id')->first();

    $response->assertRedirect('/demos/orders/'.$order->id)
        ->assertSessionHas('success', __('messages.demo.orders.created'));

    expect($order->items)->toHaveCount(2)
        ->and((float) $order->items[0]->unit_price_bam)->toBe((float) $products[0]->unit_price_bam)
        ->and($order->total_bam)->toBe(round(2 * (float) $products[0]->unit_price_bam + 3 * (float) $products[1]->unit_price_bam, 2));
});

it('rejects empty, invalid, and duplicate order items', function (): void {
    $customer = DemoCustomer::first();
    $product = DemoProduct::where('active', true)->first();

    $this->post('/demos/orders', [
        'customer_id' => $customer->id,
        'status' => 'new',
        'order_date' => now()->toDateString(),
        'items' => [],
    ])->assertSessionHasErrors('items');

    $this->post('/demos/orders', [
        'customer_id' => $customer->id,
        'status' => 'new',
        'order_date' => now()->toDateString(),
        'items' => [
            ['product_id' => $product->id, 'quantity' => 0],
        ],
    ])->assertSessionHasErrors('items.0.quantity');

    $this->post('/demos/orders', [
        'customer_id' => $customer->id,
        'status' => 'new',
        'order_date' => now()->toDateString(),
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
            ['product_id' => $product->id, 'quantity' => 2],
        ],
    ])->assertSessionHasErrors('items.1.product_id');
});

it('enforces the status workflow', function (): void {
    $order = DemoOrder::where('status', 'new')->firstOrFail();

    $this->patch('/demos/orders/'.$order->id.'/status', ['status' => 'confirmed'])
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.demo.orders.status_updated'));

    expect($order->fresh()->status)->toBe('confirmed');

    $completed = DemoOrder::where('status', 'completed')->firstOrFail();

    $this->patch('/demos/orders/'.$completed->id.'/status', ['status' => 'new'])
        ->assertSessionHasErrors('status');

    expect($completed->fresh()->status)->toBe('completed');
});

it('replaces order items on update and cascades items on delete', function (): void {
    $order = DemoOrder::with('items')->firstOrFail();
    $oldItemIds = $order->items->pluck('id')->all();
    $replacement = DemoProduct::where('active', true)
        ->whereNotIn('id', $order->items->pluck('product_id'))
        ->firstOrFail();

    $this->put('/demos/orders/'.$order->id, [
        'customer_id' => $order->customer_id,
        'status' => $order->status,
        'order_date' => $order->order_date->toDateString(),
        'items' => [
            ['product_id' => $replacement->id, 'quantity' => 4],
        ],
    ])->assertRedirect('/demos/orders/'.$order->id);

    $updated = $order->fresh();

    expect($updated->items)->toHaveCount(1)
        ->and($updated->items[0]->product_id)->toBe($replacement->id);

    foreach ($oldItemIds as $id) {
        $this->assertDatabaseMissing('demo_order_items', ['id' => $id]);
    }

    $this->delete('/demos/orders/'.$order->id)
        ->assertRedirect('/demos/orders')
        ->assertSessionHas('success', __('messages.demo.orders.delete_success'));

    $this->assertDatabaseMissing('demo_orders', ['id' => $order->id])
        ->assertDatabaseMissing('demo_order_items', ['order_id' => $order->id]);
});

it('blocks deleting a customer that still has orders', function (): void {
    $customer = DemoCustomer::whereHas('orders')->firstOrFail();

    $this->delete('/demos/customers/'.$customer->id)
        ->assertRedirect()
        ->assertSessionHasErrors('delete');

    $this->assertDatabaseHas('demo_customers', ['id' => $customer->id]);
});
