<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\User;

/**
 * The rules for adding a book to what a member holds, shared by the cart and
 * by staff adding a book to a reservation:
 *
 * - the library has a copy to lend;
 * - the member hasn't already reserved it (in a pending or ready reservation);
 * - the member stays within `library.max_active_reservations` books.
 *
 * It returns which rule failed so each caller can word the error for its reader.
 * Callers lock the member's row first, so two requests can't both pass the limit.
 */
class CheckBookCanBeReserved
{
    public const string NoCopies = 'no-copies';

    public const string AlreadyReserved = 'already-reserved';

    public const string OverLimit = 'over-limit';

    /**
     * @param  int  $alsoHolding  Books the member holds besides their active reservations, e.g. the cart's.
     * @return self::NoCopies|self::AlreadyReserved|self::OverLimit|null The failed rule, or null when the book can be added.
     */
    public function handle(User $user, Book $book, int $alsoHolding = 0): ?string
    {
        if (! $book->circulatingCopies()->exists()) {
            return self::NoCopies;
        }

        if ($user->activeReservedBooks()->where('reservation_items.book_id', $book->id)->exists()) {
            return self::AlreadyReserved;
        }

        if ($user->activeReservedBooks()->count() + $alsoHolding >= $this->limit()) {
            return self::OverLimit;
        }

        return null;
    }

    /**
     * How many books a member may hold at once.
     */
    public function limit(): int
    {
        return (int) config('library.max_active_reservations');
    }
}
