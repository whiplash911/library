<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\Cart;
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
    public function __construct(private FindActiveCart $findActiveCart) {}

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

            if (! $book->circulatingCopies()->exists()) {
                throw ValidationException::withMessages([
                    'book_id' => __('This book can\'t be reserved: the library has no copies to lend.'),
                ]);
            }

            if ($user->reservations()->active()->whereBelongsTo($book)->exists()) {
                throw ValidationException::withMessages([
                    'book_id' => __('You have already reserved this book.'),
                ]);
            }

            $limit = (int) config('library.max_active_reservations');
            $held = $user->reservations()->active()->count() + ($cart?->books()->count() ?? 0);

            if ($held >= $limit) {
                throw ValidationException::withMessages([
                    'book_id' => __('You can hold at most :max books at a time, including the books in your cart.', ['max' => $limit]),
                ]);
            }

            $cart ??= $user->cart()->create(['expires_at' => now()]);
            $cart->books()->attach($book);
            $cart->extend();

            return $cart;
        });
    }
}
