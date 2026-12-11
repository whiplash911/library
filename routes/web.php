<?php

use App\Http\Controllers\Admin\AuthenticatedSessionController as AdminSessionController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\LocaleController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogueController::class, 'index'])->name('home');

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::prefix('administration')->name('admin.')->group(function () {
    Route::get('login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('login', [AdminSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('/', OverviewController::class)->name('home');
        Route::post('logout', [AdminSessionController::class, 'destroy'])->name('logout');
    });
});
