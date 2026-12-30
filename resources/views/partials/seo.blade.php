@php
    $seo = \App\Support\Seo::forRequest(request());
    $base = rtrim((string) config('app.url'), '/');
@endphp
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<link rel="alternate" hreflang="bs" href="{{ $seo['hreflang']['bs'] }}">
<link rel="alternate" hreflang="en" href="{{ $seo['hreflang']['en'] }}">
<link rel="alternate" hreflang="x-default" href="{{ $seo['hreflang']['x-default'] }}">
@if ($seo['noindex'])
    <meta name="robots" content="noindex, follow">
@endif
<meta name="author" content="{{ config('site.person') }}">
<meta name="theme-color" content="#F7F5F0">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('site.name') }}">
<meta property="og:locale" content="{{ $seo['locale'] === 'en' ? 'en_US' : 'bs_BA' }}">
<meta property="og:locale:alternate" content="{{ $seo['locale'] === 'en' ? 'bs_BA' : 'en_US' }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
<meta property="og:image" content="{{ $base }}/og-image.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:type" content="image/png">
<meta property="og:image:alt" content="{{ trans('messages.meta.image_alt') }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['description'] }}">
<meta name="twitter:image" content="{{ $base }}/og-image.png">
<meta name="twitter:image:alt" content="{{ trans('messages.meta.image_alt') }}">
<script type="application/ld+json">{!! json_encode($seo['schema'], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
