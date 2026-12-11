<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff take a book out of a member's pending or ready reservation.
 *
 * A reservation keeps at least one book: to drop the last one, staff cancel
 * the reservation instead, so its history stays meaningful.
 */
class RemoveBookFromReservation
{
    /**
     * @throws ValidationException
     */
    public function handle(Reservation $reservation, Book $book): Reservation
    {
        return DB::transaction(function () use ($reservation, $book): Reservation {
            User::query()->whereKey($reservation->user_id)->lockForUpdate()->first();
            $reservation->refresh();

            if (! $reservation->status->isActive()) {
                throw ValidationException::withMessages([
                    'book' => __('Books can only be changed while the reservation is pending or ready.'),
                ]);
            }

            if (! $reservation->books()->whereKey($book->id)->exists()) {
                throw ValidationException::withMessages([
                    'book' => __('This book is not in the reservation.'),
                ]);
            }

            if ($reservation->items()->count() === 1) {
                throw ValidationException::withMessages([
                    'book' => __('A reservation needs at least one book. Cancel the reservation instead.'),
                ]);
            }

            $reservation->books()->detach($book);
            $reservation->touch();

            return $reservation;
        });
    }
}
