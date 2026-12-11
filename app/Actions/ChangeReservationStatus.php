<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff move a reservation on: ready for pick-up, completed or cancelled.
 *
 * Only the moves `ReservationStatus::allowedNext()` permits are accepted, and
 * each one stamps its own date. Ready reservations wait at the front desk for
 * `library.pickup_days` days.
 */
class ChangeReservationStatus
{
    public function __construct(private CancelReservation $cancelReservation) {}

    /**
     * @throws ValidationException
     */
    public function handle(Reservation $reservation, ReservationStatus $status): Reservation
    {
        return DB::transaction(function () use ($reservation, $status): Reservation {
            $reservation = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! $reservation->status->canMoveTo($status)) {
                throw ValidationException::withMessages([
                    'status' => __('This reservation can no longer be changed that way.'),
                ]);
            }

            if ($status === ReservationStatus::Cancelled) {
                return $this->cancelReservation->handle($reservation);
            }

            $reservation->forceFill(match ($status) {
                ReservationStatus::Ready => [
                    'status' => $status,
                    'ready_at' => now(),
                    'pickup_by' => Reservation::pickupDeadline(now()),
                ],
                default => [
                    'status' => $status,
                    'completed_at' => now(),
                ],
            })->save();

            return $reservation;
        });
    }
}
