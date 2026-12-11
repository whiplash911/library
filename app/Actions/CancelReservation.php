<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Validation\ValidationException;

/**
 * Cancel a reservation that is still pending or waiting for pick-up. The
 * record is kept, so it stays in the member's history.
 */
class CancelReservation
{
    /**
     * @throws ValidationException
     */
    public function handle(Reservation $reservation): Reservation
    {
        if (! $reservation->status->isActive()) {
            throw ValidationException::withMessages([
                'reservation' => __('This reservation can no longer be cancelled.'),
            ]);
        }

        $reservation->forceFill([
            'status' => ReservationStatus::Cancelled,
            'cancelled_at' => now(),
        ])->save();

        return $reservation;
    }
}
