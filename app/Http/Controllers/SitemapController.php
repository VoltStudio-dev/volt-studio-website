<?php

namespace App\Http\Controllers;

use DateTime;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(6), fn (): string => $this->buildXml());

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    private function buildXml(): string
    {
        $paths = ['/', '/services', '/about', '/demos', '/contact', '/privacy'];
        $base = rtrim((string) config('app.url'), '/');
        $lastmod = $this->lastmod();
        $lastmodXml = $lastmod !== null ? '<lastmod>'.$lastmod.'</lastmod>' : '';

        $urls = '';
        foreach ($paths as $path) {
            $bs = $base.($path === '/' ? '' : $path);
            $en = $base.'/en'.($path === '/' ? '' : $path);
            $alternates = '<xhtml:link rel="alternate" hreflang="bs" href="'.$bs.'"/>'
                .'<xhtml:link rel="alternate" hreflang="en" href="'.$en.'"/>'
                .'<xhtml:link rel="alternate" hreflang="x-default" href="'.$bs.'"/>';

            $urls .= '<url><loc>'.$bs.'</loc>'.$lastmodXml.$alternates.'</url>';
            $urls .= '<url><loc>'.$en.'</loc>'.$lastmodXml.$alternates.'</url>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" '
            .'xmlns:xhtml="http://www.w3.org/1999/xhtml">'.$urls.'</urlset>';
    }

    private function lastmod(): ?string
    {
        $value = config('sitemap.lastmod');

        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = DateTime::createFromFormat('Y-m-d', $value);

        if ($date === false || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }
}
