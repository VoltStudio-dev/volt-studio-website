<?php

use Inertia\Testing\AssertableInertia as Assert;

it('omits profile links when none are configured', function (): void {
    config([
        'site.linkedin_url' => null,
        'site.github_url' => null,
    ]);

    $this->get('/about')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('About')
            ->where('site.linkedin_url', null)
            ->where('site.github_url', null)
            ->where('t.about.links_title', 'Gdje me možete provjeriti')
        );

    $this->get('/en/about')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('About')
            ->where('site.linkedin_url', null)
            ->where('site.github_url', null)
            ->where('t.about.links_title', 'Where you can verify me')
        );
});

it('shares configured profile links on the about page in both locales', function (): void {
    config([
        'site.linkedin_url' => 'https://example.org/linkedin',
        'site.github_url' => 'https://example.org/github',
    ]);

    foreach (['/about', '/en/about'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('About')
                ->where('site.linkedin_url', 'https://example.org/linkedin')
                ->where('site.github_url', 'https://example.org/github')
            );
    }
});
