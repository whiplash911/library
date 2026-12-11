<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Take a book out of the member's reservation cart.
 *
 * Removing a book that isn't in the cart changes nothing but the cart's
 * expiry. Every change keeps the cart for another 24 hours. Returns null when
 * the member has no cart (or it has expired).
 */
class RemoveBookFromCart
{
    public function __construct(private FindActiveCart $findActiveCart) {}

    public function handle(User $user, Book $book): ?Cart
    {
        return DB::transaction(function () use ($user, $book): ?Cart {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $cart = $this->findActiveCart->handle($user);

            if ($cart === null) {
                return null;
            }

            $cart->books()->detach($book);
            $cart->extend();

            return $cart;
        });
    }
}
