<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AddBookToReservation;
use App\Actions\RemoveBookFromReservation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AddReservationBookRequest;
use App\Models\Book;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReservationBookController extends Controller
{
    /**
     * Add a book to a pending or ready reservation.
     */
    public function store(AddReservationBookRequest $request, Reservation $reservation, AddBookToReservation $addBookToReservation): RedirectResponse
    {
        $book = Book::query()->findOrFail($request->integer('book_id'));
        $addBookToReservation->handle($reservation, $book);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Added :title to the reservation.', ['title' => $book->title])]);

        return to_route('admin.reservations.show', $reservation);
    }

    /**
     * Take a book out of a pending or ready reservation. The last book stays.
     */
    public function destroy(Reservation $reservation, Book $book, RemoveBookFromReservation $removeBookFromReservation): RedirectResponse
    {
        Gate::authorize('manage', Reservation::class);

        $removeBookFromReservation->handle($reservation, $book);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Removed :title from the reservation.', ['title' => $book->title])]);

        return back();
    }
}
