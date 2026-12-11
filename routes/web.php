<?php

use App\Http\Controllers\Admin\CatalogDashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommercialPublicationController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\PredictiveAnalysisController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerAccountsController;
use App\Http\Controllers\MercadoPagoWebhookController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SearchIndexController;
use App\Http\Controllers\StorefrontController;
use App\Support\LocalDemo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('robots.txt', [SearchIndexController::class, 'robots'])->name('search.robots');
Route::get('sitemap.xml', [SearchIndexController::class, 'sitemap'])->name('search.sitemap');
Route::get('demostracion/creditos', function (): Response {
    abort_unless(LocalDemo::active(), 404);
    $photos = json_decode(File::get(base_path('scripts/demostracion/fotografias.json')), true, flags: JSON_THROW_ON_ERROR);

    return Inertia::render('shop/demo-credits', ['photos' => $photos]);
})->name('demo.credits');
Route::get('negocio', [BusinessController::class, 'about'])->name('shop.business.about');
Route::get('negocio/logotipo', [BusinessController::class, 'logo'])->name('shop.business.logo');
Route::get('catalogo', [StorefrontController::class, 'catalog'])->name('shop.catalog');
Route::get('catalogo/{product}', [StorefrontController::class, 'show'])->whereNumber('product')->name('shop.products.show');
Route::get('catalogo/{product}/fotos/{photo}', [StorefrontController::class, 'photo'])
    ->whereNumber(['product', 'photo'])->scopeBindings()->name('shop.products.photos.show');
Route::get('publicaciones/{publication}/imagen', [StorefrontController::class, 'publicationImage'])
    ->whereNumber('publication')->name('shop.publications.image');
Route::get('carrito', [CartController::class, 'index'])->name('shop.cart.index');
Route::post('carrito/productos/{product}', [CartController::class, 'store'])->whereNumber('product')->name('shop.cart.store');
Route::patch('carrito/{line}', [CartController::class, 'update'])->whereNumber('line')->name('shop.cart.update');
Route::delete('carrito/{line}', [CartController::class, 'destroy'])->whereNumber('line')->name('shop.cart.destroy');
Route::post('webhooks/mercadopago', MercadoPagoWebhookController::class)->name('webhooks.mercadopago');

Route::middleware(['auth', 'can:access-customer-panel'])->group(function () {
    Route::get('compra', [CheckoutController::class, 'show'])->name('shop.checkout.show');
    Route::post('compra', [CheckoutController::class, 'store'])->name('shop.checkout.store');
    Route::post('compra/direcciones', [CheckoutController::class, 'address'])->name('shop.checkout.address');
    Route::get('cliente/pedidos', [OrderController::class, 'index'])->name('customer.orders.index');
    Route::get('cliente/pedidos/{order}', [OrderController::class, 'show'])->name('customer.orders.show');
    Route::patch('cliente/pedidos/{order}/cancelar', [OrderController::class, 'cancel'])->name('customer.orders.cancel');
    Route::get('cliente/pedidos/{order}/pago', [PaymentController::class, 'show'])->name('customer.payments.show');
    Route::post('cliente/pedidos/{order}/pago', [PaymentController::class, 'store'])->middleware('throttle:10,1')->name('customer.payments.store');
    Route::post('cliente/pedidos/{order}/simular-pago', [PaymentController::class, 'simulate'])->middleware('throttle:12,1')->name('customer.payments.simulate');
    Route::get('cliente/direcciones', [CustomerAccountsController::class, 'addresses'])->name('customer.addresses.index');
    Route::post('cliente/direcciones', [CustomerAccountsController::class, 'saveAddress'])->name('customer.addresses.store');
    Route::patch('cliente/direcciones/{address}', [CustomerAccountsController::class, 'saveAddress'])->name('customer.addresses.update');
    Route::delete('cliente/direcciones/{address}', [CustomerAccountsController::class, 'deleteAddress'])->name('customer.addresses.destroy');
    Route::get('favoritos', [StorefrontController::class, 'favorites'])->name('shop.favorites.index');
    Route::put('favoritos/{product}', [StorefrontController::class, 'addFavorite'])->name('shop.favorites.store');
    Route::delete('favoritos/{product}', [StorefrontController::class, 'removeFavorite'])->name('shop.favorites.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn (Request $request): RedirectResponse => to_route($request->user()->role->dashboardRoute()))
        ->name('dashboard');

    Route::prefix('admin')->name('admin.')->middleware('can:access-admin-panel')->group(function () {
        Route::get('dashboard', CatalogDashboardController::class)->name('dashboard');
        Route::resource('categorias', CategoryController::class)
            ->parameters(['categorias' => 'category'])
            ->names('categories')->only(['index', 'store', 'update', 'destroy']);
        Route::resource('productos', ProductController::class)
            ->parameters(['productos' => 'product'])
            ->names('products')->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('productos/{product}/desactivar', [ProductController::class, 'deactivate'])->name('products.deactivate');
        Route::get('productos/{product}/fotos/{photo}', [ProductController::class, 'photo'])
            ->scopeBindings()->name('products.photos.show');
        Route::get('inventario', [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('inventario/productos/{product}', [InventoryController::class, 'show'])->name('inventory.show');
        Route::patch('inventario/productos/{product}/minimo', [InventoryController::class, 'minimum'])->name('inventory.minimum');
        Route::post('inventario/existencias/{item}/movimientos', [InventoryController::class, 'movement'])->name('inventory.movement');
        Route::resource('publicaciones', CommercialPublicationController::class)
            ->parameters(['publicaciones' => 'publication'])
            ->names('publications')->except('show');
        Route::get('publicaciones/{publication}/imagen', [CommercialPublicationController::class, 'image'])
            ->name('publications.image');
        Route::get('pedidos', [PurchaseController::class, 'orders'])->name('orders.index');
        Route::get('pedidos/{order}', [PurchaseController::class, 'order'])->name('orders.show');
        Route::patch('pedidos/{order}/estado', [PurchaseController::class, 'status'])->name('orders.status');
        Route::post('pedidos/{order}/reembolso', [PurchaseController::class, 'refund'])->name('orders.refund');
        Route::get('entregas', [PurchaseController::class, 'methods'])->name('delivery.index');
        Route::post('entregas', [PurchaseController::class, 'addMethod'])->name('delivery.store');
        Route::patch('entregas/{method}', [PurchaseController::class, 'updateMethod'])->name('delivery.update');
        Route::get('reportes', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reportes/ventas.csv', [ReportController::class, 'export'])->name('reports.download');
        Route::get('analitica', PredictiveAnalysisController::class)->name('predictive.index');
        Route::get('negocio', [BusinessController::class, 'edit'])->name('business.edit');
        Route::post('negocio', [BusinessController::class, 'update'])->name('business.update');
        Route::get('clientes', [CustomerAccountsController::class, 'index'])->name('customers.index');
        Route::get('clientes/{customer}', [CustomerAccountsController::class, 'show'])->name('customers.show');
        Route::patch('clientes/{customer}', [CustomerAccountsController::class, 'update'])->name('customers.update');
        Route::post('clientes/{customer}/direcciones', [CustomerAccountsController::class, 'saveCustomerAddress'])->name('customers.addresses.store');
        Route::patch('clientes/{customer}/direcciones/{address}', [CustomerAccountsController::class, 'saveCustomerAddress'])->name('customers.addresses.update');
        Route::delete('clientes/{customer}/direcciones/{address}', [CustomerAccountsController::class, 'deleteCustomerAddress'])->name('customers.addresses.destroy');
    });

    Route::prefix('cliente')->name('customer.')->middleware('can:access-customer-panel')->group(function () {
        Route::inertia('dashboard', 'dashboard')->name('dashboard');
    });
});

require __DIR__.'/settings.php';
