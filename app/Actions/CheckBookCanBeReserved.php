<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;

/**
 * The rules for adding a book to a reservation, or to the cart that becomes
 * one, shared by the cart and by staff adding a book to a reservation:
 *
 * - the library has a copy to lend;
 * - the member hasn't already reserved it (in a pending or ready reservation);
 * - the reservation (or cart) holds fewer than `Reservation::MAX_BOOKS` books;
 * - for a new reservation, the member has fewer than
 *   `library.max_active_reservations` open (pending or ready) reservations.
 *
 * It returns which rule failed so each caller can word the error for its reader.
 * Callers lock the member's row first, so two requests can't both pass a limit.
 */
class CheckBookCanBeReserved
{
    public const string NoCopies = 'no-copies';

    public const string AlreadyReserved = 'already-reserved';

    public const string ReservationFull = 'reservation-full';

    public const string TooManyReservations = 'too-many-reservations';

    /**
     * @param  int  $booksInTarget  Books already in the cart or reservation the book would join.
     * @param  bool  $startsNewReservation  Whether the books will become a new reservation (the cart).
     * @return self::NoCopies|self::AlreadyReserved|self::ReservationFull|self::TooManyReservations|null The failed rule, or null when the book can be added.
     */
    public function handle(User $user, Book $book, int $booksInTarget, bool $startsNewReservation): ?string
    {
        if (! $book->availableCopies()->exists()) {
            return self::NoCopies;
        }

        if ($user->activeReservedBooks()->where('reservation_items.book_id', $book->id)->exists()) {
            return self::AlreadyReserved;
        }

        if ($startsNewReservation && $this->openReservations($user) >= $this->maxOpenReservations()) {
            return self::TooManyReservations;
        }

        if ($booksInTarget >= Reservation::MAX_BOOKS) {
            return self::ReservationFull;
        }

        return null;
    }

    /**
     * The member's pending and ready reservations.
     */
    public function openReservations(User $user): int
    {
        return $user->reservations()->whereIn('status', ReservationStatus::active())->count();
    }

    /**
     * How many open reservations a member may have at once.
     */
    public function maxOpenReservations(): int
    {
        return (int) config('library.max_active_reservations');
    }
}
