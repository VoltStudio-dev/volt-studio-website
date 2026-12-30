<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Models\DemoCustomer;
use App\Models\DemoOrder;
use App\Models\DemoProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /** @param array<string, mixed> $filters */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        $q = trim((string) ($filters['q'] ?? ''));
        $status = (string) ($filters['status'] ?? '');
        $customerId = (int) ($filters['customer_id'] ?? 0);

        return $query
            ->when($q !== '', function (Builder $builder) use ($q): void {
                $builder->where(function (Builder $sub) use ($q): void {
                    $sub->where('demo_orders.order_number', 'like', "%{$q}%")
                        ->orWhereHas('customer', fn (Builder $customer) => $customer->where('name', 'like', "%{$q}%"));
                });
            })
            ->when($status !== '' && array_key_exists($status, DemoOrder::STATUS_FLOW), fn (Builder $builder) => $builder->where('demo_orders.status', $status))
            ->when($customerId > 0, fn (Builder $builder) => $builder->where('demo_orders.customer_id', $customerId));
    }

    private function baseQuery(): Builder
    {
        return DemoOrder::query()
            ->select('demo_orders.*')
            ->selectSub(
                'SELECT COALESCE(SUM(oi.quantity * oi.unit_price_bam), 0) FROM demo_order_items oi WHERE oi.order_id = demo_orders.id',
                'total_bam',
            )
            ->selectSub(
                'SELECT COUNT(*) FROM demo_order_items oi WHERE oi.order_id = demo_orders.id',
                'items_count',
            );
    }

    /** @return array<int, array{value: string, label: string}> */
    private function statuses(): array
    {
        $labels = trans('messages.demo.statuses');

        return array_map(
            fn (string $key): array => ['value' => $key, 'label' => $labels[$key]],
            array_keys(DemoOrder::STATUS_FLOW),
        );
    }

    /** @return array<int, array{id: int, name: string}> */
    private function customerOptions(): array
    {
        return DemoCustomer::query()->orderBy('name')->get(['id', 'name'])
            ->map(fn (DemoCustomer $c): array => ['id' => $c->id, 'name' => $c->name])
            ->all();
    }

    /** @return array<int, array{id: int, sku: string, name: string, unit_price_bam: float, stock_quantity: int, active: bool}> */
    private function productOptions(): array
    {
        return DemoProduct::query()->orderBy('name')->get(['id', 'sku', 'name', 'unit_price_bam', 'stock_quantity', 'active'])
            ->map(fn (DemoProduct $p): array => [
                'id' => $p->id,
                'sku' => $p->sku,
                'name' => $p->name,
                'unit_price_bam' => (float) $p->unit_price_bam,
                'stock_quantity' => $p->stock_quantity,
                'active' => $p->active,
            ])
            ->all();
    }

    /** @return array<string, mixed> */
    private function detail(DemoOrder $order): array
    {
        $order->load(['customer', 'items.product']);

        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'order_date' => $order->order_date?->toDateString(),
            'planned_delivery_date' => $order->planned_delivery_date?->toDateString(),
            'notes' => $order->notes,
            'customer_id' => $order->customer_id,
            'customer_name' => $order->customer?->name ?? '',
            'customer_city' => $order->customer?->city ?? '',
            'items' => $order->items->map(fn ($item): array => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name ?? '',
                'sku' => $item->product?->sku ?? '',
                'quantity' => $item->quantity,
                'unit_price_bam' => (float) $item->unit_price_bam,
                'line_total_bam' => $item->line_total_bam,
            ])->all(),
            'total_bam' => $order->items->sum(fn ($item): float => $item->line_total_bam),
        ];
    }

    public function index(Request $request): Response
    {
        $filters = [
            'q' => mb_substr(trim((string) $request->input('q')), 0, 100),
            'status' => (string) $request->input('status'),
            'customer_id' => (int) $request->input('customer_id'),
        ];

        $filteredQuery = $this->applyFilters(DemoOrder::query(), $filters);

        $summaryCount = (clone $filteredQuery)->count();
        $summaryTotal = (float) DB::table('demo_order_items')
            ->whereIn('order_id', (clone $filteredQuery)->select('id'))
            ->sum(DB::raw('quantity * unit_price_bam'));

        $byStatus = array_fill_keys(array_keys(DemoOrder::STATUS_FLOW), 0);
        $statusCounts = (clone $filteredQuery)
            ->select('status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        foreach ($statusCounts as $status => $count) {
            if (isset($byStatus[$status])) {
                $byStatus[$status] = (int) $count;
            }
        }

        $orders = $this->applyFilters($this->baseQuery()->with('customer'), $filters)
            ->latest('order_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (DemoOrder $order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'order_date' => $order->order_date?->toDateString(),
                'planned_delivery_date' => $order->planned_delivery_date?->toDateString(),
                'customer_name' => $order->customer?->name ?? '',
                'city' => $order->customer?->city ?? '',
                'items_count' => (int) $order->items_count,
                'total_bam' => round((float) $order->total_bam, 2),
            ]);

        return Inertia::render('Demos/Orders/Index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => $this->statuses(),
            'customers' => $this->customerOptions(),
            'summary' => [
                'count' => $summaryCount,
                'total_bam' => round($summaryTotal, 2),
                'by_status' => $byStatus,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Demos/Orders/Form', [
            'order' => null,
            'defaultCustomerId' => (int) $request->input('customer_id') ?: null,
            'customers' => $this->customerOptions(),
            'products' => $this->productOptions(),
            'statuses' => $this->statuses(),
            'nextStatuses' => [],
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $order = DB::transaction(function () use ($data): DemoOrder {
            $number = 'DEMO-'.now()->year.'-'.str_pad((string) $this->nextSequence(), 4, '0', STR_PAD_LEFT);

            $order = DemoOrder::create([
                'order_number' => $number,
                'customer_id' => (int) $data['customer_id'],
                'status' => $data['status'],
                'order_date' => $data['order_date'],
                'planned_delivery_date' => $data['planned_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $products = DemoProduct::query()
                ->whereIn('id', array_column($data['items'], 'product_id'))
                ->get(['id', 'unit_price_bam'])
                ->keyBy('id');

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price_bam' => $products[(int) $item['product_id']]->unit_price_bam,
                ]);
            }

            return $order;
        });

        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/orders/{$order->id}")
            ->with('success', __('messages.demo.orders.created'));
    }

    private function nextSequence(): int
    {
        $max = (int) (DB::table('demo_orders')->max('id') ?? 0);

        return $max + 1;
    }

    public function show(DemoOrder $order): Response
    {
        return Inertia::render('Demos/Orders/Show', [
            'order' => $this->detail($order),
            'allowedTransitions' => DemoOrder::STATUS_FLOW[$order->status] ?? [],
        ]);
    }

    public function edit(DemoOrder $order): Response
    {
        $detail = $this->detail($order);

        return Inertia::render('Demos/Orders/Form', [
            'order' => [
                ...$detail,
                'items' => array_map(
                    fn (array $item): array => ['product_id' => $item['product_id'], 'quantity' => $item['quantity']],
                    $detail['items'],
                ),
            ],
            'defaultCustomerId' => null,
            'customers' => $this->customerOptions(),
            'products' => $this->productOptions(),
            'statuses' => $this->statuses(),
            'nextStatuses' => DemoOrder::STATUS_FLOW[$order->status] ?? [],
        ]);
    }

    public function update(UpdateOrderRequest $request, DemoOrder $order): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $order): void {
            $order->update([
                'customer_id' => (int) $data['customer_id'],
                'status' => $data['status'],
                'order_date' => $data['order_date'],
                'planned_delivery_date' => $data['planned_delivery_date'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->delete();
            $products = DemoProduct::query()
                ->whereIn('id', array_column($data['items'], 'product_id'))
                ->get(['id', 'unit_price_bam'])
                ->keyBy('id');

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id' => (int) $item['product_id'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price_bam' => $products[(int) $item['product_id']]->unit_price_bam,
                ]);
            }
        });

        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/orders/{$order->id}")
            ->with('success', __('messages.demo.orders.updated'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, DemoOrder $order): RedirectResponse
    {
        $order->update(['status' => $request->validated('status')]);

        return back()->with('success', __('messages.demo.orders.status_updated'));
    }

    public function destroy(DemoOrder $order): RedirectResponse
    {
        $order->delete();
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/orders")
            ->with('success', __('messages.demo.orders.delete_success'));
    }
}
