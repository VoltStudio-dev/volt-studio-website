<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $path = ltrim($request->path(), '/');

        return [
            ...parent::share($request),
            'locale' => $locale,
            't' => fn () => trans('messages'),
            'site' => [
                'name' => config('site.name'),
                'person' => config('site.person'),
                'email' => config('site.email'),
                'phone' => config('site.phone'),
                'phone_href' => config('site.phone_href'),
                'city' => config('site.city'),
                'country' => config('site.country.'.$locale),
                'linkedin_url' => config('site.linkedin_url'),
                'github_url' => config('site.github_url'),
            ],
            'isDemo' => str_starts_with($path, 'demos') || str_starts_with($path, 'en/demos'),
            'demoEnabled' => (bool) config('demo.enabled'),
            'demoResetEnabled' => (bool) config('demo.reset_enabled'),
            'flash' => fn () => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
