<?php

use App\Services\DemoAnalytics;
use Database\Seeders\DemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('renders all marketing pages with the right Inertia components', function (): void {
    $this->seed(DemoSeeder::class);

    $this->get('/')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Home'));
    $this->get('/services')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Services'));
    $this->get('/about')->assertOk()->assertInertia(fn (Assert $p) => $p->component('About'));
    $this->get('/demos')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Demos/Index'));
    $this->get('/contact')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Contact'));
    $this->get('/en/contact')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Contact'));
    $this->get('/privacy')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Privacy'));
    $this->get('/en/privacy')->assertOk()->assertInertia(fn (Assert $p) => $p->component('Privacy'));
});

it('computes the home preview from seeded demo data', function (): void {
    $this->seed(DemoSeeder::class);

    $preview = app(DemoAnalytics::class)->homePreview(3);
    $expectedTotal = round(array_sum(array_column($preview, 'total_bam')), 2);

    $response = $this->get('/')->assertOk();

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('Home')
        ->has('demoPreview', 3)
        ->has('services', 5),
    );

    // Whole-number floats are serialized without a decimal part, so compare numerically.
    expect((float) $response->inertiaProps()['previewTotalBam'])->toBe((float) $expectedTotal);
});

it('shows centralized site config values and never forbidden company names', function (): void {
    // Pin the placeholder defaults so the test proves pages render the
    // centralized config regardless of the real values in the live .env.
    config([
        'site.name' => '[STUDIO NAME]',
        'site.person' => '[IME PREZIME]',
        'site.email' => 'hello@example.com',
        'site.phone' => '+387 00 000 000',
        'site.phone_href' => '+38700000000',
    ]);

    $this->seed(DemoSeeder::class);

    $response = $this->get('/')->assertOk();
    $response->assertSee('[STUDIO NAME]')
        ->assertSee('[IME PREZIME]')
        ->assertSee('hello@example.com')
        ->assertSee('+387 00 000 000');

    $forbidden = ['An'.'Go', 'Termo'.'metal', 'Tor'.'inex', 'Elektro'.'frigo', 'Inter'.'metal'];

    foreach (['/', '/services', '/about', '/demos', '/contact', '/privacy', '/en', '/en/demos/orders', '/en/privacy'] as $path) {
        $page = $this->get($path)->assertOk();
        $content = $page->getContent().' '.json_encode($page->inertiaProps());

        foreach ($forbidden as $name) {
            expect(stripos($content, $name))->toBeFalse();
        }
    }
});

it('shares demo state on /demos without noindex on the index page', function (): void {
    $this->seed(DemoSeeder::class);

    $this->get('/demos')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Demos/Index')
            ->where('isDemo', true)
            ->where('demoEnabled', true)
            ->where('demoResetEnabled', true)
            ->has('demoSummary.orders')
            ->has('demoSummary.customers')
            ->has('demoSummary.products'),
        )
        ->assertDontSee('noindex');
});

it('serves a valid sitemap and robots.txt with no demo subpages', function (): void {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml')
        ->assertSee('/en/services')
        ->assertSee('/en/privacy')
        ->assertSee('hreflang="x-default"', false)
        ->assertDontSee('<lastmod>', false)
        ->assertDontSee('/demos/orders');

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap: '.rtrim((string) config('app.url'), '/').'/sitemap.xml', false);
});
