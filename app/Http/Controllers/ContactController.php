<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Models\ContactInquiry;
use App\Notifications\NewContactInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Contact', [
            'formedAt' => now()->getTimestampMs(),
        ]);
    }

    public function store(StoreContactRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $inquiry = ContactInquiry::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'company' => $validated['company'] ?? null,
            'message' => $validated['message'],
            'locale' => $validated['locale'],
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
}
