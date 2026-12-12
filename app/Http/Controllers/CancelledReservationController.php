<?php

namespace App\Http\Controllers;

use App\Actions\CancelMemberReservation;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class CancelledReservationController extends Controller
{
    /**
     * The member cancels one of their pending reservations.
     */
    public function __invoke(Reservation $reservation, CancelMemberReservation $cancelMemberReservation): RedirectResponse
    {
        Gate::authorize('cancel', $reservation);

        $cancelMemberReservation->handle($reservation);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Your reservation is cancelled.')]);

        return back();
    }
}
