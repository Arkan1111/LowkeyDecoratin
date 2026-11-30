<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\Auth\AdminLoginController;

/*
|--------------------------------------------------------------------------
| Halaman Utama
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    if (!auth()->check()) {
        return redirect()->route('login');
    }

    return match (auth()->user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'keuangan' => redirect()->route('keuangan.dashboard'),
        'customer' => redirect()->route('customer.dashboard'),
        default => abort(403),
    };
});

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/

Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.post');

Route::get('/register', [AuthController::class, 'showRegister'])
    ->name('register');

Route::post('/register', [AuthController::class, 'register'])
    ->name('register.post');

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Login Admin
|--------------------------------------------------------------------------
*/

Route::get('/admin/login', [AdminLoginController::class, 'showLogin'])
    ->name('admin.login');

Route::post('/admin/login', [AdminLoginController::class, 'login'])
    ->name('admin.login.post');

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'index'])
            ->name('admin.dashboard');

        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->name('admin.orders.index');
    });

/*
|--------------------------------------------------------------------------
| Keuangan
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:keuangan'])
    ->prefix('keuangan')
    ->group(function () {
        Route::get('/dashboard', [FinanceController::class, 'index'])
            ->name('keuangan.dashboard');

        Route::get('/laporan', [FinanceController::class, 'report'])
            ->name('keuangan.laporan');

        Route::post('/transactions', [FinanceController::class, 'store'])
            ->name('keuangan.transactions.store');

        Route::delete('/transactions/{transaction}', [FinanceController::class, 'destroy'])
            ->name('keuangan.transactions.destroy');
    });

/*
|--------------------------------------------------------------------------
| Customer
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->group(function () {
        Route::get('/dashboard', [CustomerController::class, 'dashboard'])
            ->name('customer.dashboard');

        Route::get('/orders', [CustomerController::class, 'orders'])
            ->name('customer.orders');

        Route::post('/checkout', [CustomerController::class, 'checkout'])
            ->name('customer.checkout');
    });
