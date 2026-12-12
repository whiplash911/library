<?php

namespace App\Http\Resources;

use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\Cart;
use App\Models\Reservation;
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
        $openReservations = $user instanceof User
            ? $user->reservations()->whereIn('status', ReservationStatus::active())->count()
            : 0;

        return [
            /** Books in the order they were added. */
            'items' => CartItemResource::collection($this->books),
            /** When the cart and its books are dropped, unless it changes before then. Null for an empty cart. */
            'expires_at' => $this->expires_at?->toIso8601String(),
            'limits' => [
                /** The most books one reservation, and so the cart, may hold. */
                'max_books_per_reservation' => Reservation::MAX_BOOKS,
                /** The most pending and ready reservations a member may have at once. */
                'max_open_reservations' => (int) config('library.max_active_reservations'),
                /** The member's pending and ready reservations. */
                'open_reservations' => $openReservations,
                /** How many more books fit in the cart. */
                'remaining_books' => max(0, Reservation::MAX_BOOKS - $this->books->count()),
            ],
        ];
    }
}
