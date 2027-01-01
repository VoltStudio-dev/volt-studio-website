<?php

use Inertia\Testing\AssertableInertia as Assert;

it('renders the privacy page in both locales', function (): void {
    $this->get('/privacy')
        ->assertOk()
        ->assertDontSee('noindex')
        ->assertSee('<title>'.trans('messages.meta.privacy.title', [], 'bs').' · ', false)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Privacy')
            ->where('locale', 'bs')
            ->where('t.nav.privacy', 'Privatnost')
            ->where('t.privacy.title', 'Privatnost podataka')
        );

    $this->get('/en/privacy')
        ->assertOk()
        ->assertDontSee('noindex')
        ->assertSee('<title>'.trans('messages.meta.privacy.title', [], 'en').' · ', false)
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Privacy')
            ->where('locale', 'en')
            ->where('t.nav.privacy', 'Privacy')
            ->where('t.privacy.title', 'Privacy')
        );
});

it('includes breadcrumb structured data on the privacy page', function (): void {
    $this->get('/privacy')
        ->assertOk()
        ->assertSee('"@type":"BreadcrumbList"', false);

    $this->get('/en/privacy')
        ->assertOk()
        ->assertSee('"@type":"BreadcrumbList"', false);
});

it('exposes the privacy link label in shared translations', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('t.nav.privacy', 'Privatnost')
        );

    $this->get('/en')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('t.nav.privacy', 'Privacy')
        );
});

it('does not render an imprint block without legal details', function (): void {
    config(['site.legal_name' => null]);

    $this->get('/privacy')
        ->assertOk()
        ->assertDontSee('Imprint')
        ->assertDontSee('Registarski broj');
});
