<?php

use Database\Seeders\DemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('serves Bosnian by default on unprefixed routes', function (): void {
    $this->seed(DemoSeeder::class);

    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="bs">', false)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Home')
            ->where('locale', 'bs')
            ->has('t.nav')
            ->has('demoPreview', 3),
        );
});

it('serves English on /en prefixed routes', function (): void {
    $this->get('/en')
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Home')
            ->where('locale', 'en'),
        );
});

it('localizes services and dashboard pages in both locales', function (): void {
    $this->seed(DemoSeeder::class);

    $this->get('/services')
        ->assertOk()
        ->assertSee('<html lang="bs">', false)
        ->assertInertia(fn (Assert $page) => $page->component('Services')->where('locale', 'bs'));

    $this->get('/en/services')
        ->assertOk()
        ->assertSee('<html lang="en">', false)
        ->assertInertia(fn (Assert $page) => $page->component('Services')->where('locale', 'en'));

    $this->get('/demos/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Demos/Dashboard/Index')->where('locale', 'bs'));

    $this->get('/en/demos/dashboard')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Demos/Dashboard/Index')->where('locale', 'en'));
});

it('keeps locale switch targets resolvable without redirects', function (): void {
    $this->seed(DemoSeeder::class);

    foreach (['/en', '/en/services', '/en/about', '/en/demos', '/en/contact', '/en/demos/orders', '/en/demos/dashboard'] as $path) {
        $this->get($path)->assertOk();
    }
});

it('localizes contact validation errors by URL locale', function (): void {
    $payload = [
        'name' => 'A',
        'email' => 'not-an-email',
        'message' => 'short',
        'locale' => 'bs',
        'formed_at' => now()->getTimestampMs() - 5000,
    ];

    $bs = $this->postJson('/contact', $payload)->assertUnprocessable()->json('errors.name.0');
    $en = $this->postJson('/en/contact', [...$payload, 'locale' => 'en'])->assertUnprocessable()->json('errors.name.0');

    expect($bs)->not->toBe($en)
        ->and($bs)->toBe(__('validation.min.string', ['attribute' => __('validation.attributes.name', [], 'bs'), 'min' => 2], 'bs'))
        ->and($en)->toBe(__('validation.min.string', ['attribute' => __('validation.attributes.name', [], 'en'), 'min' => 2], 'en'));
});
