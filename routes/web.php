<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CartItemController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::redirect('/home', '/');
Route::get('/san-pham', [ProductController::class, 'index'])->name('products.index');
Route::post('/chat/reply', [ChatController::class, 'reply'])->middleware('throttle:30,1')->name('chat.reply');
Route::get('/san-pham/tim-kiem', [ProductController::class, 'search'])->name('products.search');
Route::get('/ve-chung-toi', [PageController::class, 'about'])->name('pages.about');
Route::get('/tin-tuc/{slug?}', [PageController::class, 'news'])->name('pages.news');
Route::get('/dich-vu/{slug?}', [PageController::class, 'services'])->name('pages.services');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/gio-hang', [CartController::class, 'show'])->name('cart.show');
    Route::post('/gio-hang/san-pham/{product}', [CartItemController::class, 'store'])->name('cart.items.store');
    Route::patch('/gio-hang/{item}', [CartItemController::class, 'update'])->whereNumber('item')->name('cart.items.update');
    Route::delete('/gio-hang/{item}', [CartItemController::class, 'destroy'])->whereNumber('item')->name('cart.items.destroy');

    Route::get('/thanh-toan', [OrderController::class, 'create'])->name('checkout.create');
    Route::post('/thanh-toan', [OrderController::class, 'store'])->name('checkout.store');
    Route::get('/thanh-toan/mua-ngay/{product}', [OrderController::class, 'create'])->name('checkout.buy');
    Route::post('/thanh-toan/mua-ngay/{product}', [OrderController::class, 'store'])->name('checkout.buy.store');
    Route::get('/thanh-toan/hoan-tat/{orderCode}', [OrderController::class, 'show'])->name('checkout.complete');
    Route::get('/don-hang/{orderCode}', [OrderController::class, 'detail'])->name('orders.show');
    Route::patch('/don-hang/{orderCode}/huy', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::get('/{category:slug}/{product:slug}', [ProductController::class, 'show'])
    ->scopeBindings()
    ->name('products.show');
