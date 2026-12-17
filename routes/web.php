<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WebpayController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Tienda
Route::get('/', [ProductController::class, 'index'])->name('products.index');
Route::get('/productos/{product}', [ProductController::class, 'show'])->name('products.show');

// Login
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Compras y pago (usuario autenticado)
Route::middleware('auth')->group(function () {
    Route::post('/productos/{product}/comprar', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/ordenes', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/ordenes/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/ordenes/{order}/pagar', [WebpayController::class, 'pay'])
        ->middleware('throttle:10,1')->name('webpay.pay');
});

// Retorno desde Webpay (return_url): GET o POST, sin sesión ni CSRF.
// La transacción se identifica por su token; ver WebpayPlusService::handleReturn().
Route::match(['get', 'post'], '/webpay/retorno', [WebpayController::class, 'return'])
    ->withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])
    ->middleware('throttle:30,1')
    ->name('webpay.return');

// Panel de administración
Route::prefix('admin')->name('admin.')->middleware(['auth', 'can:admin'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('/ordenes', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('/ordenes/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
    Route::get('/transacciones', [Admin\TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transacciones/{transaction}', [Admin\TransactionController::class, 'show'])->name('transactions.show');
    Route::post('/transacciones/{transaction}/estado', [Admin\TransactionController::class, 'refresh'])
        ->middleware('throttle:10,1')->name('transactions.refresh');
});
