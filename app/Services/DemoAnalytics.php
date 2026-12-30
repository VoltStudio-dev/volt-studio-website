<?php

namespace App\Services;

use App\Models\DemoOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

final class DemoAnalytics
{
    public function __construct(private readonly BamFormatter $formatter) {}

    public function recognizesRevenue(string $status): bool
    {
        return in_array($status, DemoOrder::RECOGNIZED_STATUSES, true);
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function windowBounds(?int $months): array
    {
        $count = $months ?? 6;
        $start = now()->startOfMonth()->subMonths($count - 1)->toDateString();
        $end = now()->endOfMonth()->toDateString();

        return [$start, $end];
    }

    /**
     * @return array<int, array{month: string, label: string, revenue: float, costs: float, orders: int, gross_profit: float}>
     */
    public function monthlySeries(int $months = 6): array
    {
        $count = max(1, $months);
        [$start, $end] = $this->windowBounds($count);
        $locale = app()->getLocale();

        $revenueRows = DB::table('demo_order_items as oi')
            ->join('demo_orders as o', 'o.id', '=', 'oi.order_id')
            ->join('demo_products as p', 'p.id', '=', 'oi.product_id')
            ->whereBetween('o.order_date', [$start, $end])
            ->whereIn('o.status', DemoOrder::RECOGNIZED_STATUSES)
            ->selectRaw('substr(o.order_date, 1, 7) as month')
            ->selectRaw('SUM(oi.quantity * oi.unit_price_bam) as revenue')
            ->selectRaw('SUM(oi.quantity * p.unit_cost_bam) as cost_of_goods')
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        $costRows = DB::table('demo_expenses')
            ->whereBetween('expense_date', [$start, $end])
            ->selectRaw('substr(expense_date, 1, 7) as month')
            ->selectRaw('SUM(amount_bam) as costs')
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        $orderRows = DB::table('demo_orders')
            ->whereBetween('order_date', [$start, $end])
            ->where('status', '!=', 'cancelled')
            ->selectRaw('substr(order_date, 1, 7) as month')
            ->selectRaw('COUNT(*) as orders')
            ->groupBy('month')
            ->get()
            ->keyBy('month');

        $firstMonth = now()->startOfMonth()->subMonths($count - 1);
        $series = [];

        for ($i = 0; $i < $count; $i++) {
            $month = $firstMonth->copy()->addMonths($i)->format('Y-m');
            $revenue = round((float) ($revenueRows->get($month)?->revenue ?? 0), 2);
            $costOfGoods = (float) ($revenueRows->get($month)?->cost_of_goods ?? 0);
            $costs = round((float) ($costRows->get($month)?->costs ?? 0), 2);

            $series[] = [
                'month' => $month,
                'label' => Carbon::createFromFormat('Y-m', $month)->locale($locale)->isoFormat('MMM'),
                'revenue' => $revenue,
                'costs' => $costs,
                'orders' => (int) ($orderRows->get($month)?->orders ?? 0),
                'gross_profit' => round($revenue - $costOfGoods, 2),
            ];
        }

        return $series;
    }

    /**
     * @return array{recognized_revenue_bam: float, operating_costs_bam: float, gross_profit_bam: float,
     *                gross_margin_pct: float, orders_count: int, avg_order_value_bam: float,
     *                open_orders_count: int, low_stock_count: int, months: int, formatted: array<string, string>}
     */
    public function kpis(?int $months = null): array
    {
        $window = $months ?? 6;
        $series = $this->monthlySeries($window);
        [$start, $end] = $this->windowBounds($window);
        $locale = app()->getLocale();

        $recognizedOrdersCount = (int) DB::table('demo_orders')
            ->whereBetween('order_date', [$start, $end])
            ->whereIn('status', DemoOrder::RECOGNIZED_STATUSES)
            ->count();

        $revenue = round(array_sum(array_column($series, 'revenue')), 2);
        $costs = round(array_sum(array_column($series, 'costs')), 2);
        $grossProfit = round(array_sum(array_column($series, 'gross_profit')), 2);
        $margin = $revenue > 0 ? round($grossProfit / $revenue * 100, 1) : 0.0;
        $avgOrder = $recognizedOrdersCount > 0 ? round($revenue / $recognizedOrdersCount, 2) : 0.0;

        $openOrders = DB::table('demo_orders')
            ->whereIn('status', ['new', 'confirmed', 'in_progress', 'shipped'])
            ->count();

        $lowStock = DB::table('demo_products')
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->count();

        return [
            'recognized_revenue_bam' => $revenue,
            'operating_costs_bam' => $costs,
            'gross_profit_bam' => $grossProfit,
            'gross_margin_pct' => $margin,
            'orders_count' => array_sum(array_column($series, 'orders')),
            'avg_order_value_bam' => $avgOrder,
            'open_orders_count' => $openOrders,
            'low_stock_count' => $lowStock,
            'months' => $window,
            'formatted' => [
                'recognized_revenue_bam' => $this->formatter->format($revenue, $locale),
                'operating_costs_bam' => $this->formatter->format($costs, $locale),
                'gross_profit_bam' => $this->formatter->format($grossProfit, $locale),
                'avg_order_value_bam' => $this->formatter->format($avgOrder, $locale),
                'gross_margin_pct' => $this->formatter->percent($margin),
            ],
        ];
    }

    /**
     * @return array<int, array{product_id: int, name: string, sku: string, units_sold: int, revenue_bam: float}>
     */
    public function topProducts(int $limit = 5, ?int $months = null): array
    {
        [$start, $end] = $this->windowBounds($months);

        return DB::table('demo_order_items as oi')
            ->join('demo_orders as o', 'o.id', '=', 'oi.order_id')
            ->join('demo_products as p', 'p.id', '=', 'oi.product_id')
            ->whereBetween('o.order_date', [$start, $end])
            ->whereIn('o.status', DemoOrder::RECOGNIZED_STATUSES)
            ->select('p.id as product_id', 'p.name', 'p.sku')
            ->selectRaw('SUM(oi.quantity) as units_sold')
            ->selectRaw('SUM(oi.quantity * oi.unit_price_bam) as revenue_bam')
            ->groupBy('p.id', 'p.name', 'p.sku')
            ->orderByDesc('revenue_bam')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => [
                'product_id' => (int) $row->product_id,
                'name' => (string) $row->name,
                'sku' => (string) $row->sku,
                'units_sold' => (int) $row->units_sold,
                'revenue_bam' => round((float) $row->revenue_bam, 2),
            ])
            ->all();
    }

    /**
     * @return array<int, array{customer_id: int, name: string, city: string, orders_count: int, revenue_bam: float}>
     */
    public function topCustomers(int $limit = 5, ?int $months = null): array
    {
        [$start, $end] = $this->windowBounds($months);

        return DB::table('demo_orders as o')
            ->join('demo_customers as c', 'c.id', '=', 'o.customer_id')
            ->join('demo_order_items as oi', 'oi.order_id', '=', 'o.id')
            ->whereBetween('o.order_date', [$start, $end])
            ->whereIn('o.status', DemoOrder::RECOGNIZED_STATUSES)
            ->select('c.id as customer_id', 'c.name', 'c.city')
            ->selectRaw('COUNT(DISTINCT o.id) as orders_count')
            ->selectRaw('SUM(oi.quantity * oi.unit_price_bam) as revenue_bam')
            ->groupBy('c.id', 'c.name', 'c.city')
            ->orderByDesc('revenue_bam')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => [
                'customer_id' => (int) $row->customer_id,
                'name' => (string) $row->name,
                'city' => (string) $row->city,
                'orders_count' => (int) $row->orders_count,
                'revenue_bam' => round((float) $row->revenue_bam, 2),
            ])
            ->all();
    }

    /**
     * @return array<int, array{status: string, count: int, value_bam: float}>
     */
    public function statusBreakdown(?int $months = null): array
    {
        [$start, $end] = $this->windowBounds($months);

        $rows = DB::table('demo_orders as o')
            ->leftJoin('demo_order_items as oi', 'oi.order_id', '=', 'o.id')
            ->whereBetween('o.order_date', [$start, $end])
            ->select('o.status')
            ->selectRaw('COUNT(DISTINCT o.id) as cnt')
            ->selectRaw('COALESCE(SUM(oi.quantity * oi.unit_price_bam), 0) as value_bam')
            ->groupBy('o.status')
            ->get()
            ->keyBy('status');

        $result = [];
        foreach (array_keys(DemoOrder::STATUS_FLOW) as $status) {
            $row = $rows->get($status);
            $result[] = [
                'status' => $status,
                'count' => (int) ($row?->cnt ?? 0),
                'value_bam' => round((float) ($row?->value_bam ?? 0), 2),
            ];
        }

        return $result;
    }

    /**
     * @return array<int, array{id: int, order_number: string, customer_name: string, status: string, order_date: string, total_bam: float}>
     */
    public function recentOrders(int $limit = 6): array
    {
        return DB::table('demo_orders as o')
            ->join('demo_customers as c', 'c.id', '=', 'o.customer_id')
            ->leftJoin('demo_order_items as oi', 'oi.order_id', '=', 'o.id')
            ->select('o.id', 'o.order_number', 'c.name as customer_name', 'o.status', 'o.order_date')
            ->selectRaw('COALESCE(SUM(oi.quantity * oi.unit_price_bam), 0) as total_bam')
            ->groupBy('o.id', 'o.order_number', 'c.name', 'o.status', 'o.order_date')
            ->orderByDesc('o.order_date')
            ->orderByDesc('o.id')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'order_number' => (string) $row->order_number,
                'customer_name' => (string) $row->customer_name,
                'status' => (string) $row->status,
                'order_date' => (string) $row->order_date,
                'total_bam' => round((float) $row->total_bam, 2),
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, sku: string, name: string, stock_quantity: int, reorder_level: int}>
     */
    public function lowStockProducts(int $limit = 5): array
    {
        return DB::table('demo_products')
            ->whereColumn('stock_quantity', '<=', 'reorder_level')
            ->select('id', 'sku', 'name', 'stock_quantity', 'reorder_level')
            ->orderBy('stock_quantity')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'sku' => (string) $row->sku,
                'name' => (string) $row->name,
                'stock_quantity' => (int) $row->stock_quantity,
                'reorder_level' => (int) $row->reorder_level,
            ])
            ->all();
    }

    /**
     * @return array<int, array{id: int, order_number: string, city: string, status: string, total_bam: float, order_date: string}>
     */
    public function homePreview(int $limit = 3): array
    {
        return DB::table('demo_orders as o')
            ->join('demo_customers as c', 'c.id', '=', 'o.customer_id')
            ->leftJoin('demo_order_items as oi', 'oi.order_id', '=', 'o.id')
            ->select('o.id', 'o.order_number', 'c.city', 'o.status', 'o.order_date')
            ->selectRaw('COALESCE(SUM(oi.quantity * oi.unit_price_bam), 0) as total_bam')
            ->groupBy('o.id', 'o.order_number', 'c.city', 'o.status', 'o.order_date')
            ->orderByDesc('o.order_date')
            ->orderByDesc('o.id')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => [
                'id' => (int) $row->id,
                'order_number' => (string) $row->order_number,
                'city' => (string) $row->city,
                'status' => (string) $row->status,
                'total_bam' => round((float) $row->total_bam, 2),
                'order_date' => (string) $row->order_date,
            ])
            ->all();
    }
}
