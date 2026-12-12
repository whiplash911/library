<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\Cart;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Put a book in the member's reservation cart, starting a cart if needed.
 *
 * Adding a book that is already in the cart changes nothing but the cart's
 * expiry. Every change keeps the cart for another 24 hours.
 */
class AddBookToCart
{
    public function __construct(
        private FindActiveCart $findActiveCart,
        private CheckBookCanBeReserved $checkBookCanBeReserved,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user, Book $book): Cart
    {
        return DB::transaction(function () use ($user, $book): Cart {
            // One cart change per member at a time, so two quick requests can't both pass the limit.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $cart = $this->findActiveCart->handle($user);

            if ($cart?->books()->whereKey($book->id)->exists()) {
                $cart->extend();

                return $cart;
            }

            $problem = $this->checkBookCanBeReserved->handle($user, $book, $cart?->books()->count() ?? 0, startsNewReservation: true);

            if ($problem !== null) {
                throw ValidationException::withMessages(['book_id' => match ($problem) {
                    CheckBookCanBeReserved::NoCopies => __('This book can\'t be reserved: the library has no copies to lend.'),
                    CheckBookCanBeReserved::AlreadyReserved => __('You have already reserved this book.'),
                    CheckBookCanBeReserved::ReservationFull => __('A reservation holds at most :max books.', ['max' => Reservation::MAX_BOOKS]),
                    CheckBookCanBeReserved::TooManyReservations => __('You have reached the maximum of :max open reservations.', ['max' => $this->checkBookCanBeReserved->maxOpenReservations()]),
                }]);
            }

            $cart ??= $user->cart()->create(['expires_at' => now()]);
            $cart->books()->attach($book);
            $cart->extend();

            return $cart;
        });
    }
}
