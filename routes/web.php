<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

/* ---------- Pelanggan (tanpa login — self-order via QR meja) ---------- */
Route::get('/', [CustomerController::class, 'home'])->name('customer.home');
Route::get('/pilih-meja', [CustomerController::class, 'chooseTable'])->name('customer.chooseTable');
Route::get('/order', [CustomerController::class, 'order'])->name('customer.order'); // contoh: /order?meja=1
Route::get('/meja/{table}', [CustomerController::class, 'table'])->whereNumber('table')->name('customer.table');
Route::get('/ganti-meja', [CustomerController::class, 'changeTable'])->name('customer.changeTable');
Route::get('/menu', [CustomerController::class, 'menu'])->name('customer.menu');
Route::post('/order/checkout', [CustomerController::class, 'checkout'])
    ->middleware('throttle:checkout')
    ->name('customer.checkout');
Route::get('/pesanan/{transaction:invoice_no}', [CustomerController::class, 'status'])->name('customer.status');
Route::get('/pesanan/{transaction:invoice_no}/status', [CustomerController::class, 'statusJson'])->name('customer.status.json');
Route::get('/lacak', [CustomerController::class, 'track'])->name('customer.track');

// Chatbot AI barista virtual (pelanggan tanpa login)
Route::post('/chatbot/send', [ChatbotController::class, 'sendMessage'])
    ->middleware('throttle:30,1')
    ->name('chatbot.send');

/* ---------- Tamu (staf) ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:30,1')
        ->name('login.attempt');
});

/* ---------- Harus login (admin & kasir) ---------- */
Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Manajemen pesanan masuk (self-order)
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/pesanan/{transaction}/status', [OrderController::class, 'updateStatus'])->name('orders.status');

    // Kasir (POS) untuk transaksi langsung di kasir
    Route::get('/kasir', [PosController::class, 'index'])->name('pos');
    Route::post('/kasir/checkout', [PosController::class, 'checkout'])->name('pos.checkout');

    // Menu & stok (lihat saja untuk kasir)
    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    Route::get('/riwayat-stok', [ProductController::class, 'movements'])->name('stock.movements');

    // Generator QR meja
    Route::get('/qr-meja', [QrController::class, 'index'])->name('qr.index');

    // Laporan & riwayat transaksi
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/transaksi/{transaction}', [ReportController::class, 'show'])->name('transactions.show');

    // Profil
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'updateName'])->name('profile.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    /* ---------- Khusus admin ---------- */
    Route::middleware(EnsureRole::class.':admin')->group(function () {
        Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
        Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::post('/produk/{product}/stok', [ProductController::class, 'adjust'])->name('products.adjust');
        Route::patch('/produk/{product}/stok-cepat', [ProductController::class, 'quickStock'])->name('products.quick-stock');

        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::post('/transaksi/{transaction}/batal', [ReportController::class, 'void'])->name('transactions.void');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])->name('logs.index');
    });
});
