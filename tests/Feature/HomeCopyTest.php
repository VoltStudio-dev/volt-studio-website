<?php

use Database\Seeders\DemoSeeder;
use Inertia\Testing\AssertableInertia as Assert;

it('leads the hero with the free assessment call and keeps demos secondary', function (): void {
    $this->seed(DemoSeeder::class);

    $response = $this->get('/')->assertOk();

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('Home')
        ->where('t.home.hero.cta_primary', 'Zakažite besplatan razgovor od 20 minuta')
        ->where('t.home.hero.cta_secondary', 'Pogledaj demo projekte')
        ->where('t.home.hero.offer_note', 'Bez obaveza — na razgovoru zajedno prolazimo kroz jedan proces u vašoj firmi koji oduzima previše vremena, a na kraju dobijete kratak zapis šta bi se moglo pojednostaviti ili automatizovati. Korisno i ako ne sarađujemo.')
        ->where('t.home.hero.meta', 'Radim sam · Odgovaram u roku od jednog radnog dana')
    );
});

it('mirrors the hero micro-offer and response promise in english', function (): void {
    $this->seed(DemoSeeder::class);

    $response = $this->get('/en')->assertOk();

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('Home')
        ->where('t.home.hero.cta_primary', 'Book a free 20-minute call')
        ->where('t.home.hero.cta_secondary', 'Explore demo projects')
        ->where('t.home.hero.offer_note', 'No obligation — we walk through one process in your company that takes too much time, and afterwards you get a short written note of what could be simplified or automated. Useful even if we don’t end up working together.')
        ->where('t.home.hero.meta', 'Working independently · I reply within one business day')
    );
});

it('states the response-time promise on the contact page in both locales', function (): void {
    $this->get('/contact')->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Contact')
            ->where('t.contact.response_promise', 'Odgovaram lično, u roku od jednog radnog dana.')
        );

    $this->get('/en/contact')->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Contact')
            ->where('t.contact.response_promise', 'I reply personally, within one business day.')
        );
});
