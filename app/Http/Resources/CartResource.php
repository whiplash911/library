<?php

namespace App\Http\Resources;

use App\Models\Book;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The member's reservation cart. A member without a cart gets an empty one
 * (no `expires_at`). Expects `books` loaded with catalogue details.
 *
 * @mixin Cart
 */
class CartResource extends JsonResource
{
    /**
     * Present the member's cart with its books' catalogue details, in the
     * order they were added. No cart gives an empty one.
     */
    public static function forCart(?Cart $cart): self
    {
        $cart ??= new Cart;
        $cart->setRelation('books', $cart->exists
            ? $cart->books()->withCatalogueDetails()->orderBy('cart_items.id')->get()
            : (new Book)->newCollection());

        return self::make($cart);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $reserved = $user instanceof User ? $user->activeReservedBooks()->count() : 0;
        $limit = (int) config('library.max_active_reservations');

        return [
            /** Books in the order they were added. */
            'items' => CartItemResource::collection($this->books),
            /** When the cart and its books are dropped, unless it changes before then. Null for an empty cart. */
            'expires_at' => $this->expires_at?->toIso8601String(),
            'limits' => [
                /** How many books a member may hold at once: reservations plus cart. */
                'max_books' => $limit,
                /** Books in the member's pending and ready reservations. */
                'reserved' => $reserved,
                /** How many more books fit in the cart. */
                'remaining' => max(0, $limit - $reserved - $this->books->count()),
            ],
        ];
    }
}
