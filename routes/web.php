<?php

use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman Pelanggan (Storefront)
|--------------------------------------------------------------------------
*/
Route::get('/', [ProductController::class, 'home'])->name('home');
Route::get('/katalog', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/kategori/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/tentang-kami', [ProductController::class, 'about'])->name('about');
Route::get('/kontak', [ProductController::class, 'contact'])->name('contact');

/* Keranjang Belanja */
Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::get('/keranjang/data', [CartController::class, 'json'])->name('cart.json');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
Route::patch('/keranjang/{product}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{product}', [CartController::class, 'remove'])->name('cart.remove');
Route::delete('/keranjang', [CartController::class, 'clear'])->name('cart.clear');

/* Checkout Bertahap */
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout/hitung', [CheckoutController::class, 'quote'])->name('checkout.quote');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

/* Riwayat Pesanan, Struk & Pelacakan */
Route::get('/pesanan-saya', [OrderController::class, 'index'])->name('orders.index');
Route::get('/pesanan/{orderNumber}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/pesanan/{orderNumber}/struk', [OrderController::class, 'receipt'])->name('orders.receipt');
Route::get('/lacak/{orderNumber?}', [TrackingController::class, 'index'])->name('tracking.index');

/*
|--------------------------------------------------------------------------
| Autentikasi & Panel Admin (Terpisah dari tampilan pelanggan)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.submit');
    Route::get('/setup', [AdminAuthController::class, 'showSetup'])->name('setup');
    Route::post('/setup', [AdminAuthController::class, 'storeSetup'])->name('setup.submit');

    Route::middleware('admin')->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::get('/kategori', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/produk', [AdminProductController::class, 'index'])->name('products.index');
        Route::post('/produk', [AdminProductController::class, 'store'])->name('products.store');
        Route::put('/produk/{product}', [AdminProductController::class, 'update'])->name('products.update');
        Route::delete('/produk/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');

        Route::get('/stok', [AdminProductController::class, 'stockIndex'])->name('stock.index');
        Route::patch('/stok/{product}', [AdminProductController::class, 'updateStock'])->name('stock.update');

        Route::get('/pesanan', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{orderNumber}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::patch('/pesanan/{orderNumber}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('/pesanan/{orderNumber}/pelacakan', [AdminOrderController::class, 'addTracking'])->name('orders.tracking');
        Route::get('/pesanan-poll', [AdminOrderController::class, 'apiPoll'])->name('orders.poll');

        Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('/laporan/csv', [AdminReportController::class, 'exportCsv'])->name('reports.csv');

        Route::get('/pengaturan', [AdminDashboardController::class, 'settings'])->name('settings');
        Route::put('/pengaturan/toko', [AdminDashboardController::class, 'updateStore'])->name('settings.store');
        Route::put('/pengaturan/akun', [AdminDashboardController::class, 'updateAccount'])->name('settings.account');
    });
});
