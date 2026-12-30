<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateStockRequest;
use App\Models\DemoProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /** @return array<string, string> */
    private function categoryLabels(): array
    {
        return trans('messages.demo.categories');
    }

    public function index(Request $request): Response
    {
        $q = mb_substr(trim((string) $request->input('q')), 0, 100);
        $category = (string) $request->input('category');
        $lowStock = $request->boolean('low_stock');

        $products = DemoProduct::query()
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q): void {
                $sub->where('sku', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%");
            }))
            ->when($category !== '', fn ($query) => $query->where('category', $category))
            ->when($lowStock, fn ($query) => $query->whereColumn('stock_quantity', '<=', 'reorder_level'))
            ->orderBy('sku')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (DemoProduct $product): array => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'unit' => $product->unit,
                'unit_price_bam' => (float) $product->unit_price_bam,
                'unit_cost_bam' => (float) $product->unit_cost_bam,
                'stock_quantity' => $product->stock_quantity,
                'reorder_level' => $product->reorder_level,
                'active' => $product->active,
                'is_low_stock' => $product->isLowStock(),
            ]);

        return Inertia::render('Demos/Products/Index', [
            'products' => $products,
            'filters' => ['q' => $q, 'category' => $category, 'low_stock' => $lowStock],
            'categories' => array_map(
                fn (string $key, string $label): array => ['value' => $key, 'label' => $label],
                array_keys($this->categoryLabels()),
                array_values($this->categoryLabels()),
            ),
            'categoryLabels' => $this->categoryLabels(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Demos/Products/Form', [
            'product' => null,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['active'] = (bool) ($data['active'] ?? true);
        DemoProduct::create($data);
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/products")
            ->with('success', __('messages.demo.products.created'));
    }

    public function edit(DemoProduct $product): Response
    {
        return Inertia::render('Demos/Products/Form', [
            'product' => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'unit' => $product->unit,
                'unit_price_bam' => (float) $product->unit_price_bam,
                'unit_cost_bam' => (float) $product->unit_cost_bam,
                'stock_quantity' => $product->stock_quantity,
                'reorder_level' => $product->reorder_level,
                'active' => $product->active,
                'is_low_stock' => $product->isLowStock(),
            ],
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(StoreProductRequest $request, DemoProduct $product): RedirectResponse
    {
        $data = $request->validated();
        $data['active'] = (bool) ($data['active'] ?? false);
        $product->update($data);
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/products")
            ->with('success', __('messages.demo.products.updated'));
    }

    public function destroy(DemoProduct $product): RedirectResponse
    {
        if ($product->items()->exists()) {
            return back()->withErrors(['delete' => __('messages.demo.products.has_items')]);
        }

        $product->delete();
        $prefix = app()->getLocale() === 'en' ? '/en' : '';

        return redirect()->to("{$prefix}/demos/products")
            ->with('success', __('messages.demo.products.deleted'));
    }

    public function updateStock(UpdateStockRequest $request, DemoProduct $product): RedirectResponse
    {
        $product->update(['stock_quantity' => (int) $request->validated('stock_quantity')]);

        return back()->with('success', __('messages.demo.products.stock_updated'));
    }

    /** @return array<int, array{value: string, label: string}> */
    private function categoryOptions(): array
    {
        $labels = $this->categoryLabels();

        return array_map(
            fn (string $key, string $label): array => ['value' => $key, 'label' => $label],
            array_keys($labels),
            array_values($labels),
        );
    }
}
