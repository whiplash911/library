<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff add a book to a member's pending or ready reservation.
 *
 * The book must pass the same rules as the member's cart, for the member who
 * placed the reservation.
 */
class AddBookToReservation
{
    public function __construct(private CheckBookCanBeReserved $checkBookCanBeReserved) {}

    /**
     * @throws ValidationException
     */
    public function handle(Reservation $reservation, Book $book): Reservation
    {
        return DB::transaction(function () use ($reservation, $book): Reservation {
            // Changes to a member's reservations happen one at a time, so the limit holds.
            $member = User::query()->whereKey($reservation->user_id)->lockForUpdate()->firstOrFail();
            $reservation->refresh();

            if (! $reservation->status->isActive()) {
                throw ValidationException::withMessages([
                    'book_id' => __('Books can only be changed while the reservation is pending or ready.'),
                ]);
            }

            if ($reservation->books()->whereKey($book->id)->exists()) {
                throw ValidationException::withMessages([
                    'book_id' => __('This book is already in the reservation.'),
                ]);
            }

            $problem = $this->checkBookCanBeReserved->handle($member, $book, $reservation->books()->count(), startsNewReservation: false);

            if ($problem !== null) {
                throw ValidationException::withMessages(['book_id' => match ($problem) {
                    CheckBookCanBeReserved::NoCopies => __('This book can\'t be reserved: the library has no copies to lend.'),
                    CheckBookCanBeReserved::AlreadyReserved => __('The member has already reserved this book in another reservation.'),
                    CheckBookCanBeReserved::ReservationFull => __('A reservation holds at most :max books.', ['max' => Reservation::MAX_BOOKS]),
                    CheckBookCanBeReserved::TooManyReservations => __('The member has reached the maximum of :max open reservations.', ['max' => $this->checkBookCanBeReserved->maxOpenReservations()]),
                }]);
            }

            $reservation->books()->attach($book);
            $reservation->touch();

            return $reservation;
        });
    }
}
