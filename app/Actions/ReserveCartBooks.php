<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Check out the member's cart: reserve every book in it as one reservation
 * and empty the cart.
 *
 * All or nothing: the rules are checked again (a book may have lost its last
 * copy since it was added), and if any book fails, nothing is reserved and
 * the cart stays as it is, with one message per problem.
 */
class ReserveCartBooks
{
    public function __construct(
        private FindActiveCart $findActiveCart,
        private CheckBookCanBeReserved $checkBookCanBeReserved,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(User $user): Reservation
    {
        return DB::transaction(function () use ($user): Reservation {
            // One checkout per member at a time, so a double submit can't reserve the books twice.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $cart = $this->findActiveCart->handle($user);
            $books = $cart?->books()->withCount('availableCopies')->orderBy('cart_items.id')->get();

            if ($cart === null || $books === null || $books->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
            }

            $alreadyReserved = $user->activeReservedBooks()
                ->whereIn('reservation_items.book_id', $books->modelKeys())
                ->pluck('reservation_items.book_id');
            $problems = [];

            foreach ($books as $book) {
                if ((int) $book->getAttribute('available_copies_count') === 0) {
                    $problems[] = __(':title can no longer be reserved: the library has no copies to lend.', ['title' => $book->title]);
                } elseif ($alreadyReserved->contains($book->id)) {
                    $problems[] = __('You have already reserved :title.', ['title' => $book->title]);
                }
            }

            if ($this->checkBookCanBeReserved->openReservations($user) >= $this->checkBookCanBeReserved->maxOpenReservations()) {
                $problems[] = __('You have reached the maximum of :max open reservations.', ['max' => $this->checkBookCanBeReserved->maxOpenReservations()]);
            }

            if ($books->count() > Reservation::MAX_BOOKS) {
                $problems[] = __('A reservation holds at most :max books.', ['max' => Reservation::MAX_BOOKS]);
            }

            if ($problems !== []) {
                throw ValidationException::withMessages(['cart' => $problems]);
            }

            $reservation = $user->reservations()->create(['status' => ReservationStatus::Pending]);
            $reservation->books()->attach($books->modelKeys());
            $cart->delete();

            return $reservation;
        });
    }
}
