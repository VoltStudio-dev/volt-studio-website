<?php

namespace App\Support;

use Illuminate\Http\Request;

final class Seo
{
    /** Map of normalized path (no leading slash, no locale prefix) to lang meta key. */
    private const PAGE_KEYS = [
        '' => 'home',
        'services' => 'services',
        'about' => 'about',
        'demos' => 'demos',
        'contact' => 'contact',
        'privacy' => 'privacy',
    ];

    /**
     * Build all server-side SEO data for the current request.
     *
     * @return array{
     *     locale: string,
     *     title: string,
     *     description: string,
     *     canonical: string,
     *     noindex: bool,
     *     hreflang: array<string, string>,
     *     schema: array<string, mixed>
     * }
     */
    public static function forRequest(Request $request): array
    {
        $raw = trim($request->path(), '/');

        if ($raw === 'en') {
            $normalized = '';
        } elseif (str_starts_with($raw, 'en/')) {
            $normalized = substr($raw, 3);
        } else {
            $normalized = $raw;
        }

        $locale = app()->getLocale();
        $base = rtrim((string) config('app.url'), '/');
        $canonical = $base.'/'.self::prefixedPath($normalized, $locale);

        if (str_starts_with($normalized, 'demos/')) {
            $key = 'demos';
            $noindex = true;
        } elseif (array_key_exists($normalized, self::PAGE_KEYS)) {
            $key = self::PAGE_KEYS[$normalized];
            $noindex = false;
        } else {
            $key = 'home';
            $noindex = true;
        }

        $hreflang = [];
        foreach (['bs', 'en'] as $targetLocale) {
            $hreflang[$targetLocale] = $base.'/'.self::prefixedPath($normalized, $targetLocale);
        }
        $hreflang['x-default'] = $hreflang['bs'];

        return [
            'locale' => $locale,
            'title' => trans("messages.meta.{$key}.title").' · '.config('site.name'),
            'description' => trans("messages.meta.{$key}.description"),
            'canonical' => $canonical,
            'noindex' => $noindex,
            'hreflang' => $hreflang,
            'schema' => self::structuredData($locale, $normalized, $canonical),
        ];
    }

    private static function prefixedPath(string $normalized, string $locale): string
    {
        return match (true) {
            $locale === 'en' && $normalized === '' => 'en',
            $locale === 'en' => 'en/'.$normalized,
            default => $normalized,
        };
    }

    /**
     * @return array<string, mixed>
     */
    private static function structuredData(string $locale, string $normalized, string $canonical): array
    {
        $base = rtrim((string) config('app.url'), '/');

        $graph = [
            [
                '@type' => 'Organization',
                '@id' => $base.'/#organization',
                'name' => config('site.name'),
                'url' => $base,
                'founder' => [
                    '@type' => 'Person',
                    'name' => config('site.person'),
                ],
                'email' => config('site.email'),
                'telephone' => config('site.phone_href'),
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => config('site.city'),
                    'addressCountry' => 'BA',
                ],
            ],
            [
                '@type' => 'WebSite',
                '@id' => $base.'/#website',
                'url' => $base,
                'name' => config('site.name'),
                'inLanguage' => $locale === 'en' ? 'en' : 'bs',
                'publisher' => [
                    '@id' => $base.'/#organization',
                ],
            ],
        ];

        if (in_array($normalized, ['services', 'about', 'demos', 'contact', 'privacy'], true)) {
            $graph[] = [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    [
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => trans('messages.meta.home.title'),
                        'item' => $locale === 'en' ? $base.'/en' : $base,
                    ],
                    [
                        '@type' => 'ListItem',
                        'position' => 2,
                        'name' => trans("messages.meta.{$normalized}.title"),
                        'item' => $canonical,
                    ],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@graph' => $graph,
        ];
    }
}
