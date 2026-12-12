<?php

use App\Http\Controllers\Admin\AuthenticatedSessionController as AdminSessionController;
use App\Http\Controllers\Admin\AuthorController;
use App\Http\Controllers\Admin\BookController;
use App\Http\Controllers\Admin\BookCopyController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\LoanLookupController;
use App\Http\Controllers\Admin\LostBookCopyController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\ReservationBookController;
use App\Http\Controllers\Admin\ReservationController;
use App\Http\Controllers\Admin\ReservationStatusController;
use App\Http\Controllers\Admin\ReturnedLoanItemController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserInvitationController;
use App\Http\Controllers\CancelledReservationController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationCartController;
use App\Http\Controllers\ReservationCheckoutController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [CatalogueController::class, 'index'])->name('home');

Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

Route::middleware('auth')->group(function () {
    Route::get('profile', [ProfileController::class, 'show'])->name('profile');
    Route::delete('profile/reservations/{reservation}', CancelledReservationController::class)->name('profile.reservations.cancel');

    Route::post('reservation/books', [ReservationCartController::class, 'store'])->name('reservation.books.store');
    Route::delete('reservation/books/{book}', [ReservationCartController::class, 'destroy'])->name('reservation.books.destroy');
    Route::post('reservation', ReservationCheckoutController::class)->name('reservation.store');
});

Route::prefix('administration')->name('admin.')->group(function () {
    Route::get('login', [AdminSessionController::class, 'create'])->name('login');
    Route::post('login', [AdminSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::middleware(EnsureUserIsAdmin::class)->group(function () {
        Route::get('/', OverviewController::class)->name('home');

        Route::get('loans', [LoanController::class, 'index'])->name('loans.index');
        Route::get('loans/create', [LoanController::class, 'create'])->name('loans.create');
        Route::get('loans/members', [LoanLookupController::class, 'members'])->name('loans.members');
        Route::get('loans/books', [LoanLookupController::class, 'books'])->name('loans.books');
        Route::post('loans', [LoanController::class, 'store'])->name('loans.store');
        Route::get('loans/{loan}', [LoanController::class, 'show'])->name('loans.show');
        Route::put('loans/{loan}/items/{item}/return', ReturnedLoanItemController::class)->scopeBindings()->name('loans.items.return');

        Route::get('reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::get('reservations/{reservation}', [ReservationController::class, 'show'])->name('reservations.show');
        Route::post('reservations/{reservation}/books', [ReservationBookController::class, 'store'])->name('reservations.books.store');
        Route::delete('reservations/{reservation}/books/{book}', [ReservationBookController::class, 'destroy'])->name('reservations.books.destroy');
        Route::put('reservations/{reservation}/status', ReservationStatusController::class)->name('reservations.status.update');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::post('users/{user}/invitation', [UserInvitationController::class, 'store'])->name('users.invitation.store');

        Route::get('books', [BookController::class, 'index'])->name('books.index');
        Route::get('books/create', [BookController::class, 'create'])->name('books.create');
        Route::post('books', [BookController::class, 'store'])->name('books.store');
        Route::get('books/{book}/edit', [BookController::class, 'edit'])->name('books.edit');
        Route::put('books/{book}', [BookController::class, 'update'])->name('books.update');
        Route::post('books/{book}/copies', [BookCopyController::class, 'store'])->name('books.copies.store');
        Route::put('books/{book}/copies/{copy}/lost', LostBookCopyController::class)->scopeBindings()->name('books.copies.lost');
        Route::get('authors', [AuthorController::class, 'index'])->name('authors.index');

        Route::post('logout', [AdminSessionController::class, 'destroy'])->name('logout');
    });
});
