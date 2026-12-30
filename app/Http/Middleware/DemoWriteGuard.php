<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoWriteGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('demo.enabled')) {
            $message = __('messages.common.demo_disabled');

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : back()->withErrors(['demo' => $message]);
        }

        return $next($request);
    }
}
