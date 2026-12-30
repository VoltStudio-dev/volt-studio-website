<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $paths = ['/', '/services', '/about', '/demos', '/contact'];
        $lastmod = now()->toDateString();
        $base = rtrim((string) config('app.url'), '/');

        $urls = '';
        foreach ($paths as $path) {
            $bs = $base.($path === '/' ? '' : $path);
            $en = $base.'/en'.($path === '/' ? '' : $path);
            $alternates = '<xhtml:link rel="alternate" hreflang="bs" href="'.$bs.'"/>'
                .'<xhtml:link rel="alternate" hreflang="en" href="'.$en.'"/>'
                .'<xhtml:link rel="alternate" hreflang="x-default" href="'.$bs.'"/>';

            $urls .= '<url><loc>'.$bs.'</loc><lastmod>'.$lastmod.'</lastmod>'.$alternates.'</url>';
            $urls .= '<url><loc>'.$en.'</loc><lastmod>'.$lastmod.'</lastmod>'.$alternates.'</url>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" '
            .'xmlns:xhtml="http://www.w3.org/1999/xhtml">'.$urls.'</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
