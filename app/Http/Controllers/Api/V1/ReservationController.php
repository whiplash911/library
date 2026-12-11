<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CancelReservation;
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
     * Newest first, 20 a page, including cancelled, expired and collected ones.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Reservation::class);

        /** @var User $user */
        $user = $request->user();

        return ReservationResource::collection(
            $user->reservations()
                ->with(['book' => fn ($books) => $books->withCatalogueDetails()])
                ->latest()
                ->latest('id')
                ->paginate(20),
        );
    }

    /**
     * Cancel a reservation.
     *
     * Only the member's own reservations that are pending or ready for pick-up
     * can be cancelled. The reservation is kept in the history with the status
     * `cancelled`. Another member's reservation returns 404.
     */
    public function destroy(Reservation $reservation, CancelReservation $cancelReservation): ReservationResource
    {
        Gate::authorize('cancel', $reservation);

        $cancelReservation->handle($reservation);
        $reservation->load(['book' => fn ($books) => $books->withCatalogueDetails()]);

        return ReservationResource::make($reservation);
    }
}
