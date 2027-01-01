<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\ContactInquiry;
use App\Notifications\NewContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    private const UTM_PATTERN = '/^[a-z0-9_-]{1,64}$/';

    public function create(Request $request): Response
    {
        $tracking = $this->validatedTracking([
            'utm_source' => $request->query('utm_source'),
            'utm_medium' => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'referrer' => $request->query('referer', $request->headers->get('referer')),
        ]);

        if ($tracking !== []) {
            $request->session()->put('contact_utm', $tracking);
        }

        return Inertia::render('Contact', [
            'formedAt' => now()->getTimestampMs(),
        ]);
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $tracking = $this->validatedTracking($request->session()->pull('contact_utm', []));

        $inquiry = ContactInquiry::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'company' => $validated['company'] ?? null,
            'message' => $validated['message'],
            'locale' => $validated['locale'],
            'utm_source' => $tracking['utm_source'] ?? null,
            'utm_medium' => $tracking['utm_medium'] ?? null,
            'utm_campaign' => $tracking['utm_campaign'] ?? null,
            'referrer' => $tracking['referrer'] ?? null,
            'ip_hash' => $request->input('ip_hash'),
        ]);

        if (config('site.notify_email')) {
            try {
                Notification::route('mail', (string) config('site.email'))
                    ->notify(new NewContactInquiry($inquiry));
            } catch (\Throwable $exception) {
                Log::warning('Contact inquiry notification failed: '.$exception->getMessage());
            }
        }

        return back()->with('success', __('messages.contact.success'));
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{utm_source?: string, utm_medium?: string, utm_campaign?: string, referrer?: string}
     */
    private function validatedTracking(array $raw): array
    {
        $tracking = [];

        foreach (['utm_source', 'utm_medium', 'utm_campaign'] as $key) {
            $value = $raw[$key] ?? null;

            if (is_string($value) && preg_match(self::UTM_PATTERN, $value) === 1) {
                $tracking[$key] = $value;
            }
        }

        $referrer = $raw['referrer'] ?? null;

        if (is_string($referrer)) {
            $referrer = trim($referrer);

            if ($referrer !== '') {
                $tracking['referrer'] = mb_substr($referrer, 0, 255);
            }
        }

        return $tracking;
    }
}
