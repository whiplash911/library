<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Check out the member's cart: reserve every book in it in one go and empty
 * the cart.
 *
 * All or nothing: the rules are checked again (a book may have lost its last
 * copy since it was added), and if any book fails, nothing is reserved and
 * the cart stays as it is, with one message per problem.
 */
class ReserveCartBooks
{
    public function __construct(private FindActiveCart $findActiveCart) {}

    /**
     * @return EloquentCollection<int, Reservation>
     *
     * @throws ValidationException
     */
    public function handle(User $user): EloquentCollection
    {
        return DB::transaction(function () use ($user): EloquentCollection {
            // One checkout per member at a time, so a double submit can't reserve the books twice.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $cart = $this->findActiveCart->handle($user);
            $books = $cart?->books()->withCount('circulatingCopies')->orderBy('cart_items.id')->get();

            if ($cart === null || $books === null || $books->isEmpty()) {
                throw ValidationException::withMessages(['cart' => __('Your cart is empty.')]);
            }

            $alreadyReserved = $user->reservations()->active()->whereIn('book_id', $books->modelKeys())->pluck('book_id');
            $limit = (int) config('library.max_active_reservations');
            $problems = [];

            foreach ($books as $book) {
                if ((int) $book->getAttribute('circulating_copies_count') === 0) {
                    $problems[] = __(':title can no longer be reserved: the library has no copies to lend.', ['title' => $book->title]);
                } elseif ($alreadyReserved->contains($book->id)) {
                    $problems[] = __('You have already reserved :title.', ['title' => $book->title]);
                }
            }

            if ($user->reservations()->active()->count() + $books->count() > $limit) {
                $problems[] = __('You can hold at most :max books at a time, including the books in your cart.', ['max' => $limit]);
            }

            if ($problems !== []) {
                throw ValidationException::withMessages(['cart' => $problems]);
            }

            $reservations = new EloquentCollection;

            foreach ($books as $book) {
                $reservations->push($user->reservations()->create([
                    'book_id' => $book->id,
                    'status' => ReservationStatus::Pending,
                ]));
            }

            $cart->delete();

            return $reservations;
        });
    }
}
