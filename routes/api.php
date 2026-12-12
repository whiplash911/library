<?php

use App\Http\Controllers\Api\V1\Admin\AuthorController;
use App\Http\Controllers\Api\V1\Admin\BookController;
use App\Http\Controllers\Api\V1\Admin\BookCopyController;
use App\Http\Controllers\Api\V1\Admin\LoanController;
use App\Http\Controllers\Api\V1\Admin\LostBookCopyController;
use App\Http\Controllers\Api\V1\Admin\ReturnedLoanItemController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Admin\UserInvitationController;
use App\Http\Controllers\Api\V1\ApiTokenController;
use App\Http\Controllers\Api\V1\CartCheckoutController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CartItemController;
use App\Http\Controllers\Api\V1\CurrentUserController;
use App\Http\Controllers\Api\V1\LoanController as MemberLoanController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\ReservationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('tokens', [ApiTokenController::class, 'store'])->name('tokens.store');
        Route::post('registration/complete', [RegistrationController::class, 'store'])->name('registration.complete');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('user', CurrentUserController::class)->name('user');
        Route::delete('tokens/current', [ApiTokenController::class, 'destroy'])->name('tokens.destroy');

        Route::get('cart', [CartController::class, 'show'])->name('cart.show');
        Route::delete('cart', [CartController::class, 'destroy'])->name('cart.destroy');
        Route::post('cart/items', [CartItemController::class, 'store'])->name('cart.items.store');
        Route::delete('cart/items/{book}', [CartItemController::class, 'destroy'])->name('cart.items.destroy');
        Route::post('cart/checkout', CartCheckoutController::class)->name('cart.checkout');

        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::delete('reservations/{reservation}', [ReservationController::class, 'destroy'])->name('reservations.destroy');

        Route::get('loans', [MemberLoanController::class, 'index'])->name('loans.index');

        Route::prefix('admin')->name('admin.')->group(function () {
            Route::post('users', [UserController::class, 'store'])->name('users.store');
            Route::post('users/{user}/invitation', [UserInvitationController::class, 'store'])->name('users.invitation.store');

            Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
            Route::post('loans', [LoanController::class, 'store'])->name('loans.store');
            Route::get('loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
            Route::put('loans/{loan}/items/{item}/return', ReturnedLoanItemController::class)->scopeBindings()->name('loans.items.return');

            Route::get('books', [BookController::class, 'index'])->name('books.index');
            Route::post('books', [BookController::class, 'store'])->name('books.store');
            Route::get('books/{book}', [BookController::class, 'show'])->name('books.show');
            Route::put('books/{book}', [BookController::class, 'update'])->name('books.update');
            Route::get('books/{book}/copies', [BookCopyController::class, 'index'])->name('books.copies.index');
            Route::post('books/{book}/copies', [BookCopyController::class, 'store'])->name('books.copies.store');
            Route::put('books/{book}/copies/{copy}/lost', LostBookCopyController::class)->scopeBindings()->name('books.copies.lost');
            Route::get('authors', [AuthorController::class, 'index'])->name('authors.index');
        });
    });
});
