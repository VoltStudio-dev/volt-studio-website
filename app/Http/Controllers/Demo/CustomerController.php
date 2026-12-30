<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCustomerRequest;
use App\Models\DemoCustomer;
use App\Models\DemoOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    private function totalSubquery(): string
    {
        return 'SELECT COALESCE(SUM(oi.quantity * oi.unit_price_bam), 0) '
            .'FROM demo_order_items oi JOIN demo_orders o ON o.id = oi.order_id '
            .'WHERE o.customer_id = demo_customers.id';
    }

    /** @return array<string, mixed> */
    private function detail(DemoCustomer $customer): array
    {
        return [
            'id' => $customer->id,
            'name' => $customer->name,
            'city' => $customer->city,
            'address' => $customer->address,
            'contact_person' => $customer->contact_person,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'orders_count' => $customer->orders()->count(),
            'total_bam' => round((float) $customer->orders()
                ->join('demo_order_items', 'demo_order_items.order_id', '=', 'demo_orders.id')
                ->sum(\DB::raw('demo_order_items.quantity * demo_order_items.unit_price_bam')), 2),
        ];
    }

    public function index(Request $request): Response
    {
        $q = mb_substr(trim((string) $request->input('q')), 0, 100);

        $customers = DemoCustomer::query()
            ->withCount('orders')
            ->selectSub($this->totalSubquery(), 'total_bam')
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', "%{$q}%")->orWhere('city', 'like', "%{$q}%");
            }))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (DemoCustomer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->name,
                'city' => $customer->city,
                'contact_person' => $customer->contact_person,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'orders_count' => $customer->orders_count,
                'total_bam' => round((float) $customer->total_bam, 2),
            ]);

        return Inertia::render('Demos/Customers/Index', [
            'customers' => $customers,
            'filters' => ['q' => $q],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Demos/Customers/Form', ['customer' => null]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $customer = DemoCustomer::create($request->validated());
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/customers/{$customer->id}")
            ->with('success', __('messages.demo.customers.created'));
    }

    public function show(DemoCustomer $customer): Response
    {
        $orders = $customer->orders()
            ->with('customer')
            ->select('demo_orders.*')
            ->selectSub(
                'SELECT COALESCE(SUM(oi.quantity * oi.unit_price_bam), 0) FROM demo_order_items oi WHERE oi.order_id = demo_orders.id',
                'total_bam',
            )
            ->selectSub(
                'SELECT COUNT(*) FROM demo_order_items oi WHERE oi.order_id = demo_orders.id',
                'items_count',
            )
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
                'customer_name' => $customer->name,
                'city' => $customer->city,
                'items_count' => (int) $order->items_count,
                'total_bam' => round((float) $order->total_bam, 2),
            ]);

        return Inertia::render('Demos/Customers/Show', [
            'customer' => $this->detail($customer),
            'orders' => $orders,
        ]);
    }

    public function edit(DemoCustomer $customer): Response
    {
        return Inertia::render('Demos/Customers/Form', [
            'customer' => $this->detail($customer),
        ]);
    }

    public function update(StoreCustomerRequest $request, DemoCustomer $customer): RedirectResponse
    {
        $customer->update($request->validated());
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/customers/{$customer->id}")
            ->with('success', __('messages.demo.customers.updated'));
    }

    public function destroy(DemoCustomer $customer): RedirectResponse
    {
        if ($customer->orders()->exists()) {
            return back()->withErrors(['delete' => __('messages.demo.customers.has_orders')]);
        }

        $customer->delete();
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/customers")
            ->with('success', __('messages.demo.customers.deleted'));
    }
}
