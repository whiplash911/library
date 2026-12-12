<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * A member's own reservations for their profile: pending and ready ones first,
 * then the rest, newest first within each group.
 */
class ListMemberReservations
{
    public const int PER_PAGE = 10;

    /**
     * @return LengthAwarePaginator<int, Reservation>
     */
    public function handle(User $member): LengthAwarePaginator
    {
        $active = collect(ReservationStatus::active())->map(fn (ReservationStatus $status): string => $status->value)->all();

        return $member->reservations()
            ->with(['books' => fn ($books) => $books->withCatalogueDetails()])
            ->orderByRaw('case when status in (?, ?) then 0 else 1 end', $active)
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE);
    }
}
