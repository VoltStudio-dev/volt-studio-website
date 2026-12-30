<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_full_server_side_meta_tags(): void
    {
        $this->seed(DemoSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('og:site_name', false)
            ->assertSee('twitter:card', false)
            ->assertSee('summary_large_image', false)
            ->assertSee('og:image:width', false)
            ->assertSee('og:image:height', false)
            ->assertSee('og-image.png', false)
            ->assertSee('og:image:type', false)
            ->assertSee('content="image/png"', false)
            ->assertDontSee('og-image.svg', false)
            ->assertSee('og:locale', false)
            ->assertSee('bs_BA', false)
            ->assertSee('name="author"', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('hreflang="x-default"', false)
            ->assertDontSee('"@type":"BreadcrumbList"', false)
            ->assertDontSee('noindex');
    }

    public function test_english_pages_render_english_meta_and_correct_canonical(): void
    {
        $base = rtrim((string) config('app.url'), '/');

        $this->get('/en/services')
            ->assertOk()
            ->assertSee('<title>'.trans('messages.meta.services.title', [], 'en').' · ', false)
            ->assertSee('og:locale" content="en_US', false)
            ->assertSee($base.'/en/services', false)
            ->assertSee('"@type":"BreadcrumbList"', false);
    }

    public function test_canonical_and_hreflang_ignore_query_strings(): void
    {
        $base = rtrim((string) config('app.url'), '/');

        $response = $this->get('/services?utm_source=test')
            ->assertOk()
            ->assertSee($base.'/services', false);

        $content = $response->getContent();

        expect(substr_count($content, 'rel="canonical"'))->toBe(1)
            ->and(preg_match('#rel="canonical" href="[^"?]*"#', $content))->toBe(1);
    }

    public function test_demo_subpages_are_noindex_but_demos_index_is_not(): void
    {
        $this->seed(DemoSeeder::class);

        $this->get('/demos/orders')
            ->assertOk()
            ->assertSee('noindex, follow', false);

        $this->get('/en/demos/orders')
            ->assertOk()
            ->assertSee('noindex, follow', false);

        $this->get('/demos')
            ->assertOk()
            ->assertDontSee('noindex');
    }

    public function test_sitemap_is_cached_and_has_no_lastmod(): void
    {
        Cache::forget('sitemap.xml');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('<lastmod>', false);

        self::assertTrue(Cache::has('sitemap.xml'));

        config(['sitemap.lastmod' => '2026-12-30']);
        Cache::forget('sitemap.xml');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<lastmod>2026-12-30</lastmod>', false);

        config(['sitemap.lastmod' => 'not-a-date']);
        Cache::forget('sitemap.xml');

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertDontSee('<lastmod>', false);
    }

    public function test_og_image_exists_with_declared_dimensions(): void
    {
        $svgPath = public_path('og-image.svg');

        self::assertFileExists($svgPath);

        $svgContents = (string) file_get_contents($svgPath);

        self::assertStringContainsString('width="1200"', $svgContents);
        self::assertStringContainsString('height="630"', $svgContents);

        $pngPath = public_path('og-image.png');

        self::assertFileExists($pngPath);

        $size = getimagesize($pngPath);

        self::assertIsArray($size);
        self::assertSame('image/png', $size['mime']);
        self::assertSame(1200, $size[0]);
        self::assertSame(630, $size[1]);
    }

    public function test_title_appends_site_name(): void
    {
        config(['site.name' => 'Test Studio']);

        $this->seed(DemoSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertSee('<title>'.trans('messages.meta.home.title', [], 'bs').' · Test Studio</title>', false);
    }
}
