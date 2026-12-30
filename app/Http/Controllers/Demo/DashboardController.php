<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Services\DemoAnalytics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request, DemoAnalytics $analytics): Response
    {
        $months = (int) $request->input('months', 6);
        if (! in_array($months, [3, 6, 12], true)) {
            $months = 6;
        }

        $kpis = $analytics->kpis($months);

        return Inertia::render('Demos/Dashboard/Index', [
            'months' => $months,
            'kpis' => $kpis,
            'series' => $analytics->monthlySeries($months),
            'statusBreakdown' => $analytics->statusBreakdown($months),
            'topProducts' => $analytics->topProducts(5, $months),
            'topCustomers' => $analytics->topCustomers(5, $months),
            'recentOrders' => $analytics->recentOrders(6),
            'lowStockProducts' => $analytics->lowStockProducts(5),
            'formattedKpis' => $kpis['formatted'],
            'categoryLabels' => trans('messages.demo.categories'),
        ]);
    }
}
