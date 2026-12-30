<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ContactSpamGuard
{
    /**
     * Guards the contact form with a server-issued render timestamp.
     *
     * `formed_at` is produced by ContactController::create() from the server
     * clock and echoed back unchanged by the client, so a skewed client clock
     * can never make a legitimate submission look implausible. A submission
     * must be between 3 seconds and 2 hours old; anything else (missing,
     * non-positive, future, or stale) is rejected as too fast.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (trim((string) $request->input('website')) !== '') {
            return back()->with('success', __('messages.contact.success'));
        }

        $nowMs = now()->getTimestampMs();
        $formedAt = (int) ($request->input('formed_at') ?: 0);
        $age = $nowMs - $formedAt;

        $implausible = $formedAt <= 0 || $age < 0 || $age > 7_200_000;

        if ($implausible || $age < 3000) {
            return back()->withErrors(['message' => __('messages.contact.too_fast')])->withInput();
        }

        $request->merge([
            'ip_hash' => hash('sha256', $request->ip().(string) config('app.key')),
        ]);

        return $next($request);
    }
}
