<?php

namespace App\Actions;

use App\Http\Resources\CatalogueBookResource;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * What the website needs to show a member's reservation cart and to decide
 * each Reserve button: the cart's books, the books already reserved, and how
 * close the member is to the limits.
 */
class BuildReservationState
{
    public function __construct(
        private FindActiveCart $findActiveCart,
        private CheckBookCanBeReserved $checkBookCanBeReserved,
    ) {}

    /**
     * @return array{books: array<int, array<string, mixed>>, expires_at: string|null, reserved_book_ids: array<int, int>, open_reservations: int, max_open_reservations: int, max_books: int}
     */
    public function handle(User $member, Request $request): array
    {
        $cart = $this->findActiveCart->handle($member);
        $books = $cart?->books()->withCatalogueDetails()->orderBy('cart_items.id')->get() ?? (new Book)->newCollection();

        return [
            'books' => $books->map(fn (Book $book): array => CatalogueBookResource::make($book)->resolve($request))->values()->all(),
            'expires_at' => $books->isEmpty() ? null : $cart?->expires_at?->toIso8601String(),
            'reserved_book_ids' => $member->activeReservedBooks()->pluck('reservation_items.book_id')->map(fn ($id): int => (int) $id)->values()->all(),
            'open_reservations' => $this->checkBookCanBeReserved->openReservations($member),
            'max_open_reservations' => $this->checkBookCanBeReserved->maxOpenReservations(),
            'max_books' => Reservation::MAX_BOOKS,
        ];
    }
}
