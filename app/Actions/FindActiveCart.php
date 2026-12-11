<?php

namespace App\Actions;

use App\Models\Cart;
use App\Models\User;

/**
 * The member's cart, unless they have none or it has expired. An expired cart
 * is deleted on the spot, so its books don't come back.
 */
class FindActiveCart
{
    public function handle(User $user): ?Cart
    {
        $cart = $user->cart()->first();

        if ($cart?->isExpired()) {
            $cart->delete();

            return null;
        }

        return $cart;
    }
}
