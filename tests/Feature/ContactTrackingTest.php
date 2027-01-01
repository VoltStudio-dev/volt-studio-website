<?php

use App\Models\ContactInquiry;

function validTrackingPayload(): array
{
    return [
        'name' => 'Test Korisnik',
        'email' => 'test@example.org',
        'phone' => '',
        'company' => '',
        'message' => 'Želim automatizovati evidenciju narudžbi u firmi.',
        'locale' => 'bs',
        'formed_at' => now()->getTimestampMs() - 5000,
    ];
}

it('stores utm parameters and referrer from the contact page visit', function (): void {
    $this->get('/contact?utm_source=email&utm_medium=email&utm_campaign=bl-sep2027&referer=https%3A%2F%2Fexample.org%2Fcampaign')
        ->assertOk();

    $this->post('/contact', validTrackingPayload())
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.contact.success'));

    $inquiry = ContactInquiry::firstOrFail();

    expect($inquiry->utm_source)->toBe('email')
        ->and($inquiry->utm_medium)->toBe('email')
        ->and($inquiry->utm_campaign)->toBe('bl-sep2027')
        ->and($inquiry->referrer)->toBe('https://example.org/campaign');
});

it('leaves tracking fields empty without tracking parameters', function (): void {
    $this->get('/contact')->assertOk();

    $this->post('/contact', validTrackingPayload())
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.contact.success'));

    $inquiry = ContactInquiry::firstOrFail();

    expect($inquiry->utm_source)->toBeNull()
        ->and($inquiry->utm_medium)->toBeNull()
        ->and($inquiry->utm_campaign)->toBeNull()
        ->and($inquiry->referrer)->toBeNull();
});

it('discards malformed utm values while still storing the inquiry', function (): void {
    $this->get('/contact?utm_source=bad%20value!&utm_medium=email&utm_campaign='.str_repeat('a', 65))
        ->assertOk();

    $this->post('/contact', validTrackingPayload())
        ->assertRedirect()
        ->assertSessionHas('success', __('messages.contact.success'));

    $inquiry = ContactInquiry::firstOrFail();

    expect($inquiry->utm_source)->toBeNull()
        ->and($inquiry->utm_medium)->toBe('email')
        ->and($inquiry->utm_campaign)->toBeNull();
});
