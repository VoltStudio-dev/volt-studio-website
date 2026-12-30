<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Services\DemoAnalytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request, DemoAnalytics $analytics): Response
    {
        $months = (int) $request->input('months', 6);
        if (! in_array($months, [3, 6, 12], true)) {
            $months = 6;
        }

        return Inertia::render('Demos/Reports/Index', [
            'months' => $months,
            'series' => $analytics->monthlySeries($months),
            'kpis' => $analytics->kpis($months),
            'statusBreakdown' => $analytics->statusBreakdown($months),
            'topProducts' => $analytics->topProducts(5, $months),
            'topCustomers' => $analytics->topCustomers(5, $months),
            'categoryLabels' => trans('messages.demo.categories'),
        ]);
    }
}
