<?php

namespace App\Http\Controllers;

use App\Actions\ReserveCartBooks;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ReservationCheckoutController extends Controller
{
    /**
     * Reserve every book in the member's cart, then show their reservations.
     */
    public function __invoke(Request $request, ReserveCartBooks $reserveCartBooks): RedirectResponse
    {
        Gate::authorize('create', Reservation::class);

        /** @var User $member */
        $member = $request->user();

        try {
            $reservation = $reserveCartBooks->handle($member);
        } catch (ValidationException $exception) {
            // Inertia passes on only the first message per field: keep every problem, one per line.
            throw ValidationException::withMessages(['cart' => implode("\n", $exception->errors()['cart'] ?? [])]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reservation #:id is made. We will let you know when the books are ready.', ['id' => $reservation->id])]);

        return to_route('profile', ['tab' => 'reservations']);
    }
}
