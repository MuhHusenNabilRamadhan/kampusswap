<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MetaController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WhatsappController;
use App\Http\Controllers\WishlistController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rate limiter (NFR-01)
|--------------------------------------------------------------------------
*/
RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')) . '|' . $r->ip()));
RateLimiter::for('register', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
RateLimiter::for('whatsapp', fn (Request $r) => Limit::perMinute(20)->by($r->user()?->id ?: $r->ip()));
RateLimiter::for('chatbot', fn (Request $r) => Limit::perMinute(40)->by($r->user()?->id ?: $r->ip()));

/*
|--------------------------------------------------------------------------
| Publik (tanpa login)
|--------------------------------------------------------------------------
*/
Route::get('/meta', MetaController::class);
Route::get('/items', [ItemController::class, 'index']);         // isi data dibatasi bila belum login

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

/*
|--------------------------------------------------------------------------
| Wajib login (Bearer token Sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {
    // Akun
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);

    // Barang
    Route::get('/my/items', [ItemController::class, 'mine']);
    Route::post('/items', [ItemController::class, 'store']);
    Route::get('/items/{id}', [ItemController::class, 'show'])->whereNumber('id');
    Route::match(['put', 'post'], '/items/{id}', [ItemController::class, 'update'])->whereNumber('id'); // POST + _method=PUT untuk upload foto
    Route::delete('/items/{id}', [ItemController::class, 'destroy'])->whereNumber('id');
    Route::patch('/items/{id}/status', [ItemController::class, 'setStatus'])->whereNumber('id');
    Route::post('/items/{id}/extend', [ItemController::class, 'extend'])->whereNumber('id');

    // Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index']);
    Route::post('/wishlist', [WishlistController::class, 'store']);
    Route::delete('/wishlist/{itemId}', [WishlistController::class, 'destroy'])->whereNumber('itemId');

    // Pelaporan, chatbot, WhatsApp
    Route::post('/items/{id}/reports', [ReportController::class, 'store'])->whereNumber('id');
    Route::post('/items/{id}/chatbot', [ChatbotController::class, 'ask'])->whereNumber('id')->middleware('throttle:chatbot');
    Route::get('/items/{id}/whatsapp', [WhatsappController::class, 'link'])->whereNumber('id')->middleware('throttle:whatsapp');
});
