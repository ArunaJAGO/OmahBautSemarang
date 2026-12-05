<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Admin\StockInController;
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

        Route::prefix('accounting')->name('accounting.')->group(function () {
            Route::get('/stock-ins', [StockInController::class, 'index'])->name('stock-ins.index');
            Route::post('/stock-ins', [StockInController::class, 'store'])->name('stock-ins.store');
            Route::patch('/stock-ins/{stockIn}', [StockInController::class, 'update'])->name('stock-ins.update');
            Route::delete('/stock-ins/{stockIn}', [StockInController::class, 'destroy'])->name('stock-ins.destroy');

            Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
            Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
            Route::patch('/sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
            Route::delete('/sales/{sale}', [SaleController::class, 'destroy'])->name('sales.destroy');
            Route::get('/sales/{sale}/receipt', [SaleController::class, 'receipt'])->name('sales.receipt');
            Route::get('/sales/{sale}/pdf', [SaleController::class, 'receiptPdf'])->name('sales.pdf');

            Route::get('/expenses', [ExpenseController::class, 'index'])->name('expenses.index');
            Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            Route::patch('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
            Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');

            Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/export', [ReportController::class, 'exportCsv'])->name('reports.export');
        });

        Route::post('/session/ping', fn () => response()->json([
            'ok' => true,
            'lifetime_seconds' => (int) config('session.lifetime', 120) * 60,
        ]))->name('session.ping');

        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    });
});
