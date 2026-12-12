<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff move a reservation on: ready for pick-up, completed or cancelled.
 *
 * Only the moves `ReservationStatus::allowedNext()` permits are accepted, and
 * each one stamps its own date. Ready reservations wait at the front desk for
 * `library.pickup_days` days. Completing one lends its books (`LendBooks`): it
 * is refused, and nothing changes, when a book has no copy on the shelf or the
 * member has too many open loans.
 */
class ChangeReservationStatus
{
    public function __construct(
        private CancelReservation $cancelReservation,
        private LendBooks $lendBooks,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Reservation $reservation, ReservationStatus $status, User $staff): Reservation
    {
        return DB::transaction(function () use ($reservation, $status, $staff): Reservation {
            $reservation = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            if (! $reservation->status->canMoveTo($status)) {
                throw ValidationException::withMessages([
                    'status' => __('This reservation can no longer be changed that way.'),
                ]);
            }

            if ($status === ReservationStatus::Cancelled) {
                return $this->cancelReservation->handle($reservation);
            }

            if ($status === ReservationStatus::Completed) {
                try {
                    $this->lendBooks->handle($reservation->user, $reservation->books()->get(), Loan::defaultDueOn(), $staff, $reservation);
                } catch (ValidationException $exception) {
                    // Report why on the status, which is what staff changed.
                    throw ValidationException::withMessages([
                        'status' => collect($exception->errors())->flatten()->first(),
                    ]);
                }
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
