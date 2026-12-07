<?php

use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Settings\BrandingController;
use App\Http\Controllers\Settings\WebsiteImageController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebsiteController::class, 'home'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:5,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Bakery portal (any user of a bakery)
Route::prefix('app')->middleware(['auth', 'tenant'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    // Settings (owner / manager)
    Route::prefix('settings')->name('settings.')->middleware('tenant:settings')->group(function () {
        Route::get('/branding', [BrandingController::class, 'edit'])->name('branding.edit');
        Route::put('/branding', [BrandingController::class, 'update'])->name('branding.update');
        Route::get('/website', [WebsiteImageController::class, 'index'])->name('website.index');
        Route::post('/website', [WebsiteImageController::class, 'store'])->name('website.store');
        Route::put('/website/{image}', [WebsiteImageController::class, 'update'])->name('website.update');
        Route::delete('/website/{image}', [WebsiteImageController::class, 'destroy'])->name('website.destroy');
    });
});

// Platform admin (SaaS owner)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'superadmin'])->group(function () {
    Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
    Route::put('/tenants/{tenant:id}', [TenantController::class, 'update'])->name('tenants.update');
});

// Public single-page website of each bakery: /b/{slug}
Route::get('/b/{tenant}', [WebsiteController::class, 'show'])->name('website.show');
