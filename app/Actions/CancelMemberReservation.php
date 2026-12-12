<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Validation\ValidationException;

/**
 * A member cancels their own reservation. Members may cancel only while it is
 * pending: once staff have set the books aside, only staff can cancel it.
 */
class CancelMemberReservation
{
    public function __construct(private CancelReservation $cancelReservation) {}

    /**
     * @throws ValidationException
     */
    public function handle(Reservation $reservation): Reservation
    {
        if ($reservation->status !== ReservationStatus::Pending) {
            throw ValidationException::withMessages([
                'reservation' => $reservation->status === ReservationStatus::Ready
                    ? __('This reservation is ready for pick-up. Please contact the library to cancel it.')
                    : __('This reservation can no longer be cancelled.'),
            ]);
        }

        return $this->cancelReservation->handle($reservation);
    }
}
