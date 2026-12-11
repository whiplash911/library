<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReservationPolicy
{
    /**
     * Determine whether the user can reserve books (and so use a cart).
     * Only members can: staff accounts are not library patrons.
     */
    public function create(User $user): bool
    {
        return $user->canLogIn() && $user->hasRole(UserRole::Member);
    }

    /**
     * Determine whether the user can list reservations: their own.
     */
    public function viewAny(User $user): bool
    {
        return $user->canLogIn();
    }

    /**
     * Determine whether the user can see and handle every member's reservations:
     * change their books and status. Staff only.
     */
    public function manage(User $user): bool
    {
        return $user->canLogIn() && $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can cancel the reservation: only their own.
     * Anyone else's is "not found", so ids don't reveal other members' reservations.
     */
    public function cancel(User $user, Reservation $reservation): Response
    {
        return $reservation->user()->is($user)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
