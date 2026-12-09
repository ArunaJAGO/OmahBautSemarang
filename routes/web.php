<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SystemLogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/reviews', [ReviewController::class, 'store'])
    ->middleware('throttle:3,10')
    ->name('reviews.store');

Route::prefix('admin')->name('admin.')->middleware(['admin.noindex'])->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('login.submit');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.products.index'))->name('dashboard');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::patch('/products/{product}/stock', [ProductController::class, 'updateStock'])->name('products.update-stock');
        Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');

        Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
        Route::post('/gallery', [GalleryController::class, 'store'])->name('gallery.store');
        Route::patch('/gallery/{galleryItem}', [GalleryController::class, 'update'])->name('gallery.update');
        Route::delete('/gallery/{galleryItem}', [GalleryController::class, 'destroy'])->name('gallery.destroy');

        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/reviews/{review}/status', [AdminReviewController::class, 'updateStatus'])->name('reviews.update-status');
        Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');

        Route::get('/system-logs', [SystemLogController::class, 'index'])->name('logs.index');
        Route::get('/system-logs/report.json', [SystemLogController::class, 'reportJson'])->name('logs.json');
        Route::post('/system-logs/simulate', [SystemLogController::class, 'simulate'])->name('logs.simulate');
        Route::delete('/system-logs/clear', [SystemLogController::class, 'clear'])->name('logs.clear');

        Route::post('/session/ping', fn () => response()->json([
            'ok' => true,
            'lifetime_seconds' => (int) config('session.lifetime', 120) * 60,
        ]))->name('session.ping');

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
