<?php

use App\Http\Controllers;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Settings;
use Illuminate\Support\Facades\Route;

// Public: the bakery website (by domain or PRIMARY_TENANT), otherwise the platform page.
Route::get('/', [Controllers\WebsiteController::class, 'home'])->name('home');
Route::get('/platform', [Controllers\WebsiteController::class, 'platform'])->name('platform');
Route::get('/b/{tenant}', [Controllers\WebsiteController::class, 'show'])->name('website.show');
Route::get('/lang/{locale}', Controllers\LocaleController::class)->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// ---------------- Bakery portal ----------------
Route::prefix('app')->middleware(['auth', 'tenant'])->group(function () {
    Route::get('/', Controllers\DashboardController::class)->name('dashboard');

    // Settings
    Route::prefix('settings')->name('settings.')->middleware('can:settings')->group(function () {
        Route::get('/branding', [Settings\BrandingController::class, 'edit'])->name('branding.edit');
        Route::put('/branding', [Settings\BrandingController::class, 'update'])->name('branding.update');
        Route::get('/website', [Settings\WebsiteImageController::class, 'index'])->name('website.index');
        Route::post('/website', [Settings\WebsiteImageController::class, 'store'])->name('website.store');
        Route::put('/website/{image}', [Settings\WebsiteImageController::class, 'update'])->name('website.update');
        Route::delete('/website/{image}', [Settings\WebsiteImageController::class, 'destroy'])->name('website.destroy');
    });
    Route::resource('users', Controllers\UserController::class)->except(['show', 'destroy'])->middleware('can:users');
    Route::resource('stations', Controllers\StationController::class)->except(['destroy', 'create'])->middleware('can:stations');

    // Production
    Route::middleware('can:materials')->group(function () {
        Route::resource('suppliers', Controllers\SupplierController::class)->only(['index', 'store', 'update']);
        Route::resource('materials', Controllers\MaterialController::class)->except(['destroy', 'create']);
        Route::resource('receipts', Controllers\MaterialReceiptController::class)->only(['index', 'create', 'store', 'show']);
    });
    Route::middleware('can:products')->group(function () {
        Route::resource('products', Controllers\ProductController::class)->except(['destroy', 'show']);
        Route::post('categories', [Controllers\ProductController::class, 'storeCategory'])->name('categories.store');
        Route::get('products/{product}/recipe', [Controllers\RecipeController::class, 'edit'])->name('recipes.edit');
        Route::put('products/{product}/recipe', [Controllers\RecipeController::class, 'update'])->name('recipes.update');
    });
    Route::middleware('can:production')->group(function () {
        Route::resource('batches', Controllers\ProductionBatchController::class)->only(['index', 'create', 'store', 'show']);
        Route::get('kitchen', [Controllers\ProductionBatchController::class, 'kitchen'])->name('kitchen.index');
    });
    Route::get('dispatches', [Controllers\DispatchController::class, 'index'])->name('dispatches.index');
    Route::get('dispatches/{dispatch}', [Controllers\DispatchController::class, 'show'])->name('dispatches.show');
    Route::middleware('can:dispatch')->group(function () {
        Route::get('dispatch/new', [Controllers\DispatchController::class, 'create'])->name('dispatches.create');
        Route::post('dispatches', [Controllers\DispatchController::class, 'store'])->name('dispatches.store');
    });
    Route::put('dispatches/{dispatch}/receive', [Controllers\DispatchController::class, 'receive'])->name('dispatches.receive')->middleware('can:receive_dispatch');

    // Sales
    Route::middleware('can:pos')->group(function () {
        Route::get('pos', [Controllers\PosController::class, 'index'])->name('pos.index');
        Route::get('pos/{station}', [Controllers\PosController::class, 'show'])->name('pos.show');
        Route::post('pos/{station}', [Controllers\PosController::class, 'store'])->name('pos.store');
    });
    Route::get('sales', [Controllers\SaleController::class, 'index'])->name('sales.index');
    Route::get('sales/{sale}', [Controllers\SaleController::class, 'show'])->name('sales.show');
    Route::get('stations/{station}/stock', [Controllers\StationController::class, 'stock'])->name('stations.stock');
    Route::put('stations/{station}/prices', [Controllers\StationController::class, 'prices'])->name('stations.prices')->middleware('can:set_price');

    Route::middleware('can:customers')->group(function () {
        Route::resource('customers', Controllers\CustomerController::class)->only(['index', 'store', 'update', 'show']);
    });
    Route::middleware('can:invoices')->group(function () {
        Route::resource('invoices', Controllers\InvoiceController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('invoices/{invoice}/payments', [Controllers\InvoiceController::class, 'pay'])->name('invoices.pay');
        Route::post('invoices/{invoice}/confirm', [Controllers\InvoiceController::class, 'confirm'])->name('invoices.confirm');
        Route::post('invoices/{invoice}/cancel', [Controllers\InvoiceController::class, 'cancel'])->name('invoices.cancel');
    });
    Route::middleware('can:day_closing')->group(function () {
        Route::resource('closings', Controllers\DayClosingController::class)->only(['index', 'create', 'store', 'show']);
    });
    Route::resource('expenses', Controllers\ExpenseController::class)->except(['create', 'show'])->middleware('can:expenses');
    Route::get('reports', [Controllers\ReportController::class, 'index'])->name('reports.index')->middleware('can:reports');
});

// ---------------- Platform admin ----------------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'superadmin'])->group(function () {
    Route::get('/tenants', [Admin\TenantController::class, 'index'])->name('tenants.index');
    Route::put('/tenants/{tenant:id}', [Admin\TenantController::class, 'update'])->name('tenants.update');
    Route::get('/plans', [Admin\PlanController::class, 'index'])->name('plans.index');
    Route::post('/plans', [Admin\PlanController::class, 'store'])->name('plans.store');
    Route::put('/plans/{plan}', [Admin\PlanController::class, 'update'])->name('plans.update');
});
