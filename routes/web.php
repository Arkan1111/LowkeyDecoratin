<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PettyCashController;

// HALAMAN UTAMA
Route::get('/', function () {
    if (!auth()->check()) {
        return view('customer.home');
    }

    return match (auth()->user()->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'keuangan' => redirect()->route('keuangan.dashboard'),
        'customer' => redirect()->route('customer.dashboard'),
        default => redirect()->route('login'),
    };
});

// LOGIN DAN REGISTER
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.post');

    Route::get('/register', [AuthController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [AuthController::class, 'register'])
        ->name('register.post');

    Route::get('/admin/login', [AdminLoginController::class, 'create'])
        ->name('admin.login');

    Route::post('/admin/login', [AdminLoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('admin.login.store');
});

// LOGOUT
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ADMIN
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->group(function () {

        Route::get('/dashboard', [AdminController::class, 'index'])
            ->name('admin.dashboard');

        Route::get('/categories', [AdminController::class, 'categories'])
            ->name('admin.categories');

        Route::post('/categories', [AdminController::class, 'storeCategory'])
            ->name('admin.categories.store');

        Route::put('/categories/{category}', [AdminController::class, 'updateCategory'])
            ->name('admin.categories.update');

        Route::delete('/categories/{category}', [AdminController::class, 'destroyCategory'])
            ->name('admin.categories.destroy');

        Route::get('/products', [AdminController::class, 'products'])
            ->name('admin.products');

        Route::post('/products', [AdminController::class, 'storeProduct'])
            ->name('admin.products.store');

        Route::put('/products/{product}', [AdminController::class, 'updateProduct'])
            ->name('admin.products.update');

        Route::delete('/products/{product}', [AdminController::class, 'destroyProduct'])
            ->name('admin.products.destroy');

        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->name('admin.orders');

        Route::put('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])
            ->name('admin.orders.status');
    });

// KEUANGAN
Route::middleware(['auth', 'role:keuangan'])
    ->prefix('keuangan')
    ->group(function () {

        // DASHBOARD
        Route::get('/dashboard', [FinanceController::class, 'index'])
            ->name('keuangan.dashboard');

        // LAPORAN
        Route::get('/laporan', [FinanceController::class, 'report'])
            ->name('keuangan.laporan');

        Route::post('/transactions', [FinanceController::class, 'store'])
            ->name('keuangan.transactions.store');

        Route::delete('/transactions/{transaction}', [FinanceController::class, 'destroy'])
            ->name('keuangan.transactions.destroy');

        // PEMBAYARAN
        Route::get('/pembayaran', [PaymentController::class, 'index'])
            ->name('keuangan.pembayaran');

        Route::put('/pembayaran/{order}/approve', [PaymentController::class, 'approve'])
            ->name('keuangan.pembayaran.approve');

        Route::put('/pembayaran/{order}/reject', [PaymentController::class, 'reject'])
            ->name('keuangan.pembayaran.reject');

        // PETTY CASH
        Route::get('/petty-cash', [PettyCashController::class, 'index'])
            ->name('keuangan.petty-cash');

        Route::post('/petty-cash', [PettyCashController::class, 'store'])
            ->name('keuangan.petty-cash.store');

        Route::put('/petty-cash/{pettyCash}', [PettyCashController::class, 'update'])
            ->name('keuangan.petty-cash.update');

        Route::delete('/petty-cash/{pettyCash}', [PettyCashController::class, 'destroy'])
            ->name('keuangan.petty-cash.destroy');
    });

// CUSTOMER
Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->group(function () {

        Route::get('/dashboard', [CustomerController::class, 'index'])
            ->name('customer.dashboard');

        Route::post('/checkout', [CustomerController::class, 'checkout'])
            ->name('customer.checkout');

        Route::get('/orders', [CustomerController::class, 'orders'])
            ->name('customer.orders');

        Route::post('/orders/{order}/payment', [PaymentController::class, 'submit'])
            ->name('customer.payment.submit');
    });
