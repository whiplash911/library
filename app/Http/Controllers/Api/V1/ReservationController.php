<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CancelMemberReservation;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class ReservationController extends Controller
{
    /**
     * List the member's reservations.
     *
     * Newest first, 20 a page, including cancelled and completed ones.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Reservation::class);

        /** @var User $user */
        $user = $request->user();

        return ReservationResource::collection(
            $user->reservations()
                ->with(['books' => fn ($books) => $books->withCatalogueDetails()])
                ->latest()
                ->latest('id')
                ->paginate(20),
        );
    }

    /**
     * Cancel a reservation.
     *
     * Only the member's own pending reservations can be cancelled. Once the
     * books are ready for pick-up, only the library can cancel it (422). The reservation is kept in the history with the status
     * `cancelled`. Another member's reservation returns 404.
     */
    public function destroy(Reservation $reservation, CancelMemberReservation $cancelMemberReservation): ReservationResource
    {
        Gate::authorize('cancel', $reservation);

        $cancelMemberReservation->handle($reservation);
        $reservation->load(['books' => fn ($books) => $books->withCatalogueDetails()]);

        return ReservationResource::make($reservation);
    }
}
