<?php

$phone = env('SITE_PHONE') ?: '+387 00 000 000';

/**
 * Derive the tel: href from the display phone number when no explicit
 * SITE_PHONE_HREF is set: strip spaces, dashes and parentheses, keep digits
 * and the leading "+".
 */
$phoneHref = env('SITE_PHONE_HREF') ?: preg_replace('/[\s\-\(\)]/', '', $phone);

return [
    'name' => env('SITE_NAME') ?: '[STUDIO NAME]',
    'person' => env('SITE_PERSON') ?: '[IME PREZIME]',
    'email' => env('SITE_EMAIL') ?: 'hello@example.com',
    'phone' => $phone,
    'phone_href' => $phoneHref,
    'city' => 'Banja Luka',
    'country' => [
        'bs' => 'Bosna i Hercegovina',
        'en' => 'Bosnia and Herzegovina',
    ],
    'notify_email' => (bool) env('SITE_NOTIFY_EMAIL', false),
    'linkedin_url' => env('SITE_LINKEDIN_URL') ?: null,
    'github_url' => env('SITE_GITHUB_URL') ?: null,
];
