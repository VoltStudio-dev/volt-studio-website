<?php

namespace App\Http\Controllers;

use App\Services\DemoAnalytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function home(DemoAnalytics $analytics): Response
    {
        $preview = $analytics->homePreview(3);

        return Inertia::render('Home', [
            'demoPreview' => $preview,
            'previewTotalBam' => (float) round(array_sum(array_column($preview, 'total_bam')), 2),
            'services' => array_map(
                fn (array $item): array => [
                    'title' => $item['title'],
                    'body' => $item['body'],
                ],
                trans('messages.services.items'),
            ),
        ]);
    }

    public function services(): Response
    {
        return Inertia::render('Services');
    }

    public function about(): Response
    {
        return Inertia::render('About');
    }

    public function privacy(): Response
    {
        return Inertia::render('Privacy');
    }

    public function demosIndex(Request $request): Response
    {
        return Inertia::render('Demos/Index', [
            'demoSummary' => [
                'orders' => \DB::table('demo_orders')->count(),
                'customers' => \DB::table('demo_customers')->count(),
                'products' => \DB::table('demo_products')->count(),
            ],
        ]);
    }
}
