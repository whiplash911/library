<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeReservationStatus;
use App\Enums\ReservationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateReservationStatusRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ReservationStatusController extends Controller
{
    /**
     * Mark a reservation ready for pick-up, completed or cancelled.
     */
    public function __invoke(UpdateReservationStatusRequest $request, Reservation $reservation, ChangeReservationStatus $changeReservationStatus): RedirectResponse
    {
        $status = ReservationStatus::from($request->string('status')->value());
        $changeReservationStatus->handle($reservation, $status, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => match ($status) {
            ReservationStatus::Ready => __('The reservation is ready for pick-up.'),
            ReservationStatus::Completed => __('The reservation is completed.'),
            default => __('The reservation is cancelled.'),
        }]);

        return back();
    }
}
