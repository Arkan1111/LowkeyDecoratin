<?php

use App\Http\Controllers\Auth\CustomerLoginController;
use App\Http\Controllers\Auth\CustomerRegisterController;
use App\Http\Controllers\Auth\AdminLoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Customer\CatalogController;
use App\Http\Controllers\Customer\CustomerPaymentController;
use App\Http\Controllers\Customer\ReservationController as CustomerReservationController;
use App\Http\Controllers\CustomerQuotaController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Keuangan\DashboardController as KeuanganDashboardController;
use App\Http\Controllers\Keuangan\FinancialReportController;
use App\Http\Controllers\Keuangan\PaymentController as KeuanganPaymentController;
use App\Http\Controllers\Keuangan\PettyCashController as KeuanganPettyCashController;
use App\Http\Controllers\PaymentController as LegacyPaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ==========================================
// BERANDA PUBLIK (LANDING PAGE CUSTOMER)
// ==========================================

Route::get('/', function () {
    return view('customer.home');
})->name('home');


// ==========================================
// CEK KUOTA CUSTOMER
// ==========================================

Route::get('/cek-kuota', [
    CustomerQuotaController::class,
    'index'
])->name('customer.cek-kuota');


// ==========================================
// KATALOG PAKET & INSPIRATION BOARD (PUBLIK)
// ==========================================

Route::get('/paket', [CatalogController::class, 'packages'])
    ->name('customer.packages');

Route::get('/paket/{slug}', [CatalogController::class, 'showPackage'])
    ->name('customer.packages.show');

Route::get('/inspirasi', [CatalogController::class, 'inspirations'])
    ->name('customer.inspirations');

Route::get('/inspirasi/{slug}', [CatalogController::class, 'showInspiration'])
    ->name('customer.inspirations.show');


// ==========================================
// ROUTE GUEST
// ==========================================

Route::middleware('guest')->group(function () {

    // LOGIN CUSTOMER
    Route::get('/login', [
        CustomerLoginController::class,
        'create'
    ])->name('login');

    Route::post('/login', [
        CustomerLoginController::class,
        'store'
    ])->middleware('throttle:5,1')
        ->name('customer.login.store');

    // REGISTER CUSTOMER
    Route::get('/register', [
        CustomerRegisterController::class,
        'create'
    ])->name('register');

    Route::post('/register', [
        CustomerRegisterController::class,
        'store'
    ])->middleware('throttle:5,1')
        ->name('register.store');


    // LOGIN ADMIN & KEUANGAN
    Route::get('/admin/login', [
        AdminLoginController::class,
        'create'
    ])->name('admin.login');

    Route::post('/admin/login', [
        AdminLoginController::class,
        'store'
    ])->middleware('throttle:5,1')
        ->name('admin.login.store');

    // FORGOT PASSWORD - CUSTOMER
    Route::get('/forgot-password', [
        ForgotPasswordController::class,
        'showCustomerForm'
    ])->name('password.request');

    Route::post('/forgot-password', [
        ForgotPasswordController::class,
        'sendResetLinkEmail'
    ])->middleware('throttle:1,1')
        ->name('password.email');

    // FORGOT PASSWORD - ADMIN
    Route::get('/admin/forgot-password', [
        ForgotPasswordController::class,
        'showAdminForm'
    ])->name('admin.password.request');

    Route::post('/admin/forgot-password', [
        ForgotPasswordController::class,
        'sendResetLinkEmail'
    ])->middleware('throttle:1,1')
        ->name('admin.password.email');

    // RESET PASSWORD - CUSTOMER
    Route::get('/reset-password/{token}', [
        ResetPasswordController::class,
        'showCustomerForm'
    ])->name('password.reset');

    Route::post('/reset-password/{token}', [
        ResetPasswordController::class,
        'reset'
    ])->name('password.update');

    // RESET PASSWORD - ADMIN
    Route::get('/admin/reset-password/{token}', [
        ResetPasswordController::class,
        'showAdminForm'
    ])->name('admin.password.reset');

    Route::post('/admin/reset-password/{token}', [
        ResetPasswordController::class,
        'reset'
    ])->name('admin.password.update');
});

// ==========================================
// LOGOUT
// ==========================================

Route::post('/logout', function (Request $request) {

    Auth::logout();

    $request->session()->invalidate();

    $request->session()->regenerateToken();

    return redirect('/login')->with(
        'status',
        'Anda telah berhasil keluar.'
    );
})->middleware('auth')->name('logout');


// ==========================================
// DASHBOARD ADMIN
// ==========================================

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // DASHBOARD
        Route::get('/dashboard', [
            \App\Http\Controllers\Admin\AdminDashboardController::class,
            'index'
        ])->name('dashboard');


        // MENGELOLA DATA KATEGORI
        Route::get('/kategori', [
            \App\Http\Controllers\Admin\CategoryController::class,
            'index'
        ])->name('categories');

        Route::post('/kategori', [
            \App\Http\Controllers\Admin\CategoryController::class,
            'store'
        ])->name('categories.store');

        Route::put('/kategori/{category}', [
            \App\Http\Controllers\Admin\CategoryController::class,
            'update'
        ])->name('categories.update');

        Route::delete('/kategori/{category}', [
            \App\Http\Controllers\Admin\CategoryController::class,
            'destroy'
        ])->name('categories.destroy');


        // MENGELOLA DATA PAKET & ADD-ON
        Route::get('/paket', [
            \App\Http\Controllers\Admin\PackageController::class,
            'index'
        ])->name('packages');

        Route::post('/paket', [
            \App\Http\Controllers\Admin\PackageController::class,
            'store'
        ])->name('packages.store');

        Route::put('/paket/{package}', [
            \App\Http\Controllers\Admin\PackageController::class,
            'update'
        ])->name('packages.update');

        Route::delete('/paket/{package}', [
            \App\Http\Controllers\Admin\PackageController::class,
            'destroy'
        ])->name('packages.destroy');

        Route::patch('/paket/{package}/toggle-status', [
            \App\Http\Controllers\Admin\PackageController::class,
            'toggleStatus'
        ])->name('packages.toggle-status');


        // MENGELOLA DATA RESERVASI
        Route::get('/reservasi', [
            \App\Http\Controllers\Admin\ReservationController::class,
            'index'
        ])->name('reservations');

        Route::get('/reservasi/laporan', [
            \App\Http\Controllers\Admin\ReservationController::class,
            'export'
        ])->name('reservations.export');

        Route::post('/reservasi', [
            \App\Http\Controllers\Admin\ReservationController::class,
            'store'
        ])->name('reservations.store');

        Route::patch('/reservasi/{reservation}/status', [
            \App\Http\Controllers\Admin\ReservationController::class,
            'updateStatus'
        ])->name('reservations.update-status');

        Route::delete('/reservasi/{reservation}', [
            \App\Http\Controllers\Admin\ReservationController::class,
            'destroy'
        ])->name('reservations.destroy');


        // MENGELOLA KONTEN & PORTOFOLIO
        Route::get('/portofolio', [
            \App\Http\Controllers\Admin\PortfolioController::class,
            'index'
        ])->name('portfolio');

        Route::post('/portofolio', [
            \App\Http\Controllers\Admin\PortfolioController::class,
            'store'
        ])->name('portfolio.store');

        Route::put('/portofolio/{inspiration}', [
            \App\Http\Controllers\Admin\PortfolioController::class,
            'update'
        ])->name('portfolio.update');

        Route::delete('/portofolio/{inspiration}', [
            \App\Http\Controllers\Admin\PortfolioController::class,
            'destroy'
        ])->name('portfolio.destroy');

        Route::patch('/portofolio/{inspiration}/toggle-featured', [
            \App\Http\Controllers\Admin\PortfolioController::class,
            'toggleFeatured'
        ])->name('portfolio.toggle-featured');


        // MENGELOLA DATA PENGGUNA
        Route::get('/pengguna', [
            \App\Http\Controllers\Admin\UserController::class,
            'index'
        ])->name('users');

        Route::post('/pengguna', [
            \App\Http\Controllers\Admin\UserController::class,
            'store'
        ])->name('users.store');

        Route::put('/pengguna/{user}', [
            \App\Http\Controllers\Admin\UserController::class,
            'update'
        ])->name('users.update');

        Route::delete('/pengguna/{user}', [
            \App\Http\Controllers\Admin\UserController::class,
            'destroy'
        ])->name('users.destroy');

        Route::patch('/pengguna/{user}/toggle-status', [
            \App\Http\Controllers\Admin\UserController::class,
            'toggleStatus'
        ])->name('users.toggle-status');
    });


// ==========================================
// DASHBOARD DAN MANAJEMEN KEUANGAN
// ==========================================

Route::middleware(['auth', 'role:keuangan'])
    ->prefix('keuangan')
    ->name('keuangan.')
    ->group(function () {

        // DASHBOARD KEUANGAN
        Route::get('/dashboard', [
            KeuanganDashboardController::class,
            'index'
        ])->name('dashboard');


        // ==================================
        // MENGELOLA PEMBAYARAN
        // ==================================

        // DAFTAR PEMBAYARAN
        Route::get('/pembayaran', [
            KeuanganPaymentController::class,
            'index'
        ])->name('pembayaran.index');

        // DETAIL PEMBAYARAN
        Route::get('/pembayaran/{payment}', [
            KeuanganPaymentController::class,
            'show'
        ])->whereNumber('payment')
            ->name('pembayaran.show');

        // VERIFIKASI PEMBAYARAN
        Route::patch('/pembayaran/{payment}/verifikasi', [
            KeuanganPaymentController::class,
            'verify'
        ])->whereNumber('payment')
            ->name('pembayaran.verify');

        // TOLAK PEMBAYARAN
        Route::patch('/pembayaran/{payment}/tolak', [
            KeuanganPaymentController::class,
            'reject'
        ])->whereNumber('payment')
            ->name('pembayaran.reject');

        // MENCATAT KAS KECIL
        Route::get('/kas-kecil', [
            KeuanganPettyCashController::class,
            'index'
        ])->name('kas-kecil.index');

        Route::post('/kas-kecil', [
            KeuanganPettyCashController::class,
            'store'
        ])->name('kas-kecil.store');

        // MELIHAT LAPORAN KEUANGAN
        Route::get('/laporan', [
            FinancialReportController::class,
            'index'
        ])->name('laporan.index');

        // EXPORT LAPORAN EXCEL
        Route::get('/laporan/export', [
            FinancialReportController::class,
            'export'
        ])->name('laporan.export');
    });


// ==========================================
// RESERVASI & PEMBAYARAN CUSTOMER
// ==========================================

Route::middleware(['auth', 'role:customer'])
    ->group(function () {

        Route::get('/reservasi', [CustomerReservationController::class, 'create'])
            ->name('customer.reservations.create');

        Route::post('/reservasi', [CustomerReservationController::class, 'store'])
            ->name('customer.reservations.store');

        Route::get('/cek-status-pembayaran', [CustomerReservationController::class, 'index'])
            ->name('customer.reservations.index');

        Route::get('/reservasi/riwayat', [CustomerReservationController::class, 'index'])
            ->name('customer.reservations.history');

        Route::get('/reservasi/{reservation}', [CustomerReservationController::class, 'show'])
            ->name('customer.reservations.show');

        Route::patch('/reservasi/{reservation}/batal', [CustomerReservationController::class, 'cancel'])
            ->name('customer.reservations.cancel');

        Route::post('/reservasi/{reservation}/pembayaran', [CustomerPaymentController::class, 'store'])
            ->name('customer.reservations.payments.store');

    });


// ==========================================
// CUSTOMER (CHECKOUT PRODUK LEGACY)
// ==========================================

Route::middleware(['auth', 'role:customer'])
    ->prefix('customer')
    ->name('customer.')
    ->group(function () {

        Route::get('/dashboard', [CustomerController::class, 'index'])
            ->name('dashboard');

        Route::post('/checkout', [CustomerController::class, 'checkout'])
            ->name('checkout');

        Route::get('/orders', [CustomerController::class, 'orders'])
            ->name('orders');

        Route::post('/orders/{order}/payment', [LegacyPaymentController::class, 'submit'])
            ->name('payment.submit');
    });
