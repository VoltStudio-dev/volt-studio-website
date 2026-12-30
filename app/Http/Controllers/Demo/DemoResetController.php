<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Services\DemoResetService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DemoResetController extends Controller
{
    public function __invoke(Request $request, DemoResetService $service): Response
    {
        if (! config('demo.reset_enabled')) {
            $message = __('messages.common.demo_disabled');

            return $request->expectsJson()
                ? response()->json(['message' => $message], 403)
                : back()->withErrors(['demo' => $message]);
        }

        $service->reset();

        return back()->with('success', __('messages.common.reset_done'));
    }
}
