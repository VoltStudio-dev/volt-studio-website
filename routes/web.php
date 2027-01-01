<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\Demo\CustomerController;
use App\Http\Controllers\Demo\DashboardController;
use App\Http\Controllers\Demo\DemoResetController;
use App\Http\Controllers\Demo\OrderController;
use App\Http\Controllers\Demo\ProductController;
use App\Http\Controllers\Demo\ReportController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\ContactSpamGuard;
use App\Http\Middleware\DemoWriteGuard;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

$register = function (string $prefix): void {
    Route::prefix($prefix)->group(function () use ($prefix) {
        $name = fn (string $key): string => ($prefix === 'en' ? 'en.' : '').$key;

        Route::get('/', [PageController::class, 'home'])->name($name('home'));
        Route::get('/services', [PageController::class, 'services'])->name($name('services'));
        Route::get('/about', [PageController::class, 'about'])->name($name('about'));
        Route::get('/demos', [PageController::class, 'demosIndex'])->name($name('demos'));
        Route::get('/contact', [ContactController::class, 'create'])->name($name('contact.create'));
        Route::post('/contact', [ContactController::class, 'store'])
            ->middleware(['throttle:contact', ContactSpamGuard::class]);
        Route::get('/privacy', [PageController::class, 'privacy'])->name($name('privacy'));

        Route::get('/demos/dashboard', [DashboardController::class, 'index']);
        Route::get('/demos/orders', [OrderController::class, 'index']);
        Route::get('/demos/orders/create', [OrderController::class, 'create']);
        Route::get('/demos/orders/{order}', [OrderController::class, 'show'])->whereNumber('order');
        Route::get('/demos/orders/{order}/edit', [OrderController::class, 'edit'])->whereNumber('order');
        Route::get('/demos/customers', [CustomerController::class, 'index']);
        Route::get('/demos/customers/create', [CustomerController::class, 'create']);
        Route::get('/demos/customers/{customer}', [CustomerController::class, 'show'])->whereNumber('customer');
        Route::get('/demos/customers/{customer}/edit', [CustomerController::class, 'edit'])->whereNumber('customer');
        Route::get('/demos/products', [ProductController::class, 'index']);
        Route::get('/demos/products/create', [ProductController::class, 'create']);
        Route::get('/demos/products/{product}/edit', [ProductController::class, 'edit'])->whereNumber('product');
        Route::get('/demos/reports', [ReportController::class, 'index']);

        Route::middleware(['throttle:demo-writes', DemoWriteGuard::class])->group(function () {
            Route::post('/demos/orders', [OrderController::class, 'store']);
            Route::put('/demos/orders/{order}', [OrderController::class, 'update'])->whereNumber('order');
            Route::patch('/demos/orders/{order}/status', [OrderController::class, 'updateStatus'])->whereNumber('order');
            Route::delete('/demos/orders/{order}', [OrderController::class, 'destroy'])->whereNumber('order');
            Route::post('/demos/customers', [CustomerController::class, 'store']);
            Route::put('/demos/customers/{customer}', [CustomerController::class, 'update'])->whereNumber('customer');
            Route::delete('/demos/customers/{customer}', [CustomerController::class, 'destroy'])->whereNumber('customer');
            Route::post('/demos/products', [ProductController::class, 'store']);
            Route::put('/demos/products/{product}', [ProductController::class, 'update'])->whereNumber('product');
            Route::delete('/demos/products/{product}', [ProductController::class, 'destroy'])->whereNumber('product');
            Route::patch('/demos/products/{product}/stock', [ProductController::class, 'updateStock'])->whereNumber('product');
        });

        Route::post('/demos/reset', [DemoResetController::class, '__invoke'])
            ->middleware([DemoWriteGuard::class, 'throttle:demo-reset']);
    });
};

$register('');
$register('en');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', function (): Response {
    $base = rtrim((string) config('app.url'), '/');

    $content = "User-agent: *\nAllow: /\n\nSitemap: {$base}/sitemap.xml\n";

    return response($content, 200, ['Content-Type' => 'text/plain']);
})->name('robots');
