<?php

use App\Models\DemoCustomer;
use App\Models\DemoProduct;
use Database\Seeders\DemoSeeder;

beforeEach(function (): void {
    $this->seed(DemoSeeder::class);
});

function productPayload(array $overrides = []): array
{
    return array_merge([
        'sku' => 'DEMO-TEST-999',
        'name' => 'Test proizvod',
        'category' => 'electrical',
        'unit' => 'kom',
        'unit_price_bam' => 120.50,
        'unit_cost_bam' => 75.00,
        'stock_quantity' => 12,
        'reorder_level' => 4,
        'active' => true,
    ], $overrides);
}

it('creates and edits products while rejecting duplicate SKUs', function (): void {
    $this->post('/demos/products', productPayload())
        ->assertRedirect('/demos/products')
        ->assertSessionHas('success', __('messages.demo.products.created'));

    $product = DemoProduct::where('sku', 'DEMO-TEST-999')->firstOrFail();

    $this->put('/demos/products/'.$product->id, productPayload(['name' => 'Izmijenjeni proizvod', 'sku' => 'DEMO-TEST-999']))
        ->assertRedirect('/demos/products')
        ->assertSessionHas('success', __('messages.demo.products.updated'));

    expect($product->fresh()->name)->toBe('Izmijenjeni proizvod');

    $existing = DemoProduct::firstOrFail();
    $this->post('/demos/products', productPayload(['sku' => $existing->sku]))
        ->assertSessionHasErrors('sku');
});

it('sets absolute stock and rejects negative values', function (): void {
    $product = DemoProduct::firstOrFail();

    $this->patch('/demos/products/'.$product->id.'/stock', ['stock_quantity' => 42])
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.demo.products.stock_updated'));

    expect($product->fresh()->stock_quantity)->toBe(42);

    $this->patch('/demos/products/'.$product->id.'/stock', ['stock_quantity' => -1])
        ->assertSessionHasErrors('stock_quantity');

    expect($product->fresh()->stock_quantity)->toBe(42);
});

it('blocks deleting a product referenced in order items', function (): void {
    $product = DemoProduct::whereHas('items')->firstOrFail();

    $this->delete('/demos/products/'.$product->id)
        ->assertRedirect()
        ->assertSessionHasErrors('delete');

    $this->assertDatabaseHas('demo_products', ['id' => $product->id]);
});

it('performs full customer CRUD', function (): void {
    $this->post('/demos/customers', [
        'name' => 'Novi demo kupac',
        'city' => 'Banja Luka',
        'address' => 'Ulica primjera 1, Banja Luka',
        'contact_person' => 'Demo Kontakt',
        'email' => 'novi@example.test',
        'phone' => '+387 00 999 001',
    ])->assertRedirect()
        ->assertSessionHas('success', __('messages.demo.customers.created'));

    $customer = DemoCustomer::where('name', 'Novi demo kupac')->firstOrFail();

    $this->get('/demos/customers/'.$customer->id)
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Demos/Customers/Show')->where('customer.name', 'Novi demo kupac')->etc());

    $this->put('/demos/customers/'.$customer->id, [
        'name' => 'Izmijenjeni demo kupac',
        'city' => 'Mostar',
    ])->assertRedirect('/demos/customers/'.$customer->id);

    expect($customer->fresh()->city)->toBe('Mostar');

    $this->delete('/demos/customers/'.$customer->id)
        ->assertRedirect('/demos/customers')
        ->assertSessionHas('success', __('messages.demo.customers.deleted'));

    $this->assertDatabaseMissing('demo_customers', ['id' => $customer->id]);
});
