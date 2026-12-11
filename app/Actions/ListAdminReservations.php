<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\ReservationItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * List every member's reservations for staff, newest first, a page at a time.
 *
 * @phpstan-type AdminReservationFilters array{member: string, status: string|null, from: string|null, to: string|null}
 */
class ListAdminReservations
{
    /** Reservations per page. */
    public const int PER_PAGE = 25;

    /**
     * Each reservation comes with its member, `items_count` and `first_book_title`.
     *
     * @param  AdminReservationFilters  $filters  `from` and `to` are `Y-m-d` days on the library's clock (`library.timezone`), inclusive.
     * @return LengthAwarePaginator<int, Reservation>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        // Every word must match the member's first or last name, email or card number, so "Мария Петрова" finds her.
        $words = preg_split('/\s+/u', $filters['member'], -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return Reservation::query()
            ->with('user')
            ->withCount('items')
            ->addSelect(['first_book_title' => ReservationItem::query()
                ->select('books.title')
                ->join('books', 'books.id', 'reservation_items.book_id')
                ->whereColumn('reservation_items.reservation_id', 'reservations.id')
                ->orderBy('reservation_items.id')
                ->limit(1),
            ])
            ->when($words !== [], fn (Builder $reservations) => $reservations->whereHas('user', function (Builder $users) use ($words): void {
                foreach ($words as $word) {
                    $like = "%{$this->escapeLike($word)}%";
                    $users->where(fn (Builder $matches) => $matches
                        ->whereLike('first_name', $like)
                        ->orWhereLike('last_name', $like)
                        ->orWhereLike('email', $like)
                        ->orWhereLike('card_number', $like));
                }
            }))
            ->when($filters['status'], fn (Builder $reservations, string $status) => $reservations->where('status', ReservationStatus::from($status)))
            ->when($filters['from'], fn (Builder $reservations, string $from) => $reservations->where('created_at', '>=', Carbon::parse($from, config()->string('library.timezone'))->startOfDay()->utc()))
            ->when($filters['to'], fn (Builder $reservations, string $to) => $reservations->where('created_at', '<=', Carbon::parse($to, config()->string('library.timezone'))->endOfDay()->utc()))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '\\%_');
    }
}
