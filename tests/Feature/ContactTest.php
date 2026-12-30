<?php

use App\Models\ContactInquiry;
use Inertia\Testing\AssertableInertia as Assert;

function validContactPayload(string $locale = 'bs'): array
{
    return [
        'name' => 'Test Korisnik',
        'email' => 'test@example.org',
        'phone' => '+387 61 123 456',
        'company' => 'Primjer d.o.o.',
        'message' => 'Želim automatizovati evidenciju narudžbi u firmi.',
        'locale' => $locale,
        'formed_at' => now()->getTimestampMs() - 5000,
    ];
}

it('stores a valid inquiry with locale and hashed ip', function (): void {
    $this->post('/contact', validContactPayload('bs'))
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.contact.success'));

    $this->assertDatabaseCount('contact_inquiries', 1);
    $inquiry = ContactInquiry::first();

    expect($inquiry->name)->toBe('Test Korisnik')
        ->and($inquiry->email)->toBe('test@example.org')
        ->and($inquiry->locale)->toBe('bs')
        ->and($inquiry->ip_hash)->toHaveLength(64)
        ->and($inquiry->read_at)->toBeNull();
});

it('issues formed_at from the server clock when rendering the form', function (): void {
    $before = now()->getTimestampMs();

    $response = $this->get('/contact')->assertOk();

    $response->assertInertia(fn (Assert $page): Assert => $page
        ->component('Contact')
        ->has('formedAt'),
    );

    $formedAt = $response->inertiaProps()['formedAt'];

    expect($formedAt)->toBeInt()
        ->and($formedAt)->toBeGreaterThanOrEqual($before)
        ->and($formedAt)->toBeLessThanOrEqual(now()->getTimestampMs());
});

it('accepts the server-issued timestamp regardless of the client clock', function (): void {
    $formedAt = $this->get('/contact')->assertOk()->inertiaProps()['formedAt'];

    $this->travel(5)->seconds();

    $this->post('/contact', [...validContactPayload(), 'formed_at' => $formedAt])
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.contact.success'));

    $this->assertDatabaseCount('contact_inquiries', 1);
});

it('rejects missing, short, and invalid fields with localized errors', function (): void {
    $this->postJson('/contact', [
        'name' => 'A',
        'email' => 'invalid',
        'message' => 'short',
        'locale' => 'bs',
        'formed_at' => now()->getTimestampMs() - 5000,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'message']);

    $this->assertDatabaseCount('contact_inquiries', 0);
});

it('silently accepts honeypot submissions without storing them', function (): void {
    $this->post('/contact', [...validContactPayload(), 'website' => 'https://spam.example'])
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.contact.success'));

    $this->assertDatabaseCount('contact_inquiries', 0);
});

it('rejects submissions faster than three seconds after form render', function (): void {
    $this->post('/contact', [...validContactPayload(), 'formed_at' => now()->getTimestampMs() - 500])
        ->assertRedirect()
        ->assertSessionHasErrors(['message' => __('messages.contact.too_fast')]);

    $this->assertDatabaseCount('contact_inquiries', 0);
});

it('rejects missing or implausible formed_at timestamps', function (?int $formedAt): void {
    $payload = validContactPayload();

    if ($formedAt === null) {
        unset($payload['formed_at']);
    } else {
        $payload['formed_at'] = $formedAt;
    }

    $this->post('/contact', $payload)
        ->assertRedirect()
        ->assertSessionHasErrors(['message' => __('messages.contact.too_fast')]);

    $this->assertDatabaseCount('contact_inquiries', 0);
})->with([
    'absent' => [null],
    'zero' => [0],
    'one' => [1],
    'future' => [fn (): int => now()->getTimestampMs() + 60_000],
    'older than two hours' => [fn (): int => now()->getTimestampMs() - 7_300_000],
]);

it('throttles after three contact attempts within the window', function (): void {
    for ($i = 0; $i < 3; $i++) {
        $this->post('/contact', validContactPayload())->assertRedirect();
    }

    $this->post('/contact', validContactPayload())
        ->assertRedirect()
        ->assertSessionHasErrors([
            'message' => __('messages.contact.throttled', ['email' => config('site.email')]),
        ]);

    $this->assertDatabaseCount('contact_inquiries', 3);
});

it('produces different validation copy for Bosnian and English', function (): void {
    $bs = $this->postJson('/contact', [...validContactPayload('bs'), 'name' => ''])
        ->assertUnprocessable()
        ->json('errors.name.0');

    $en = $this->postJson('/en/contact', [...validContactPayload('en'), 'name' => ''])
        ->assertUnprocessable()
        ->json('errors.name.0');

    expect($bs)->not->toBe($en);
});
