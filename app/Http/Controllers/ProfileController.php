<?php

namespace App\Http\Controllers;

use App\Actions\ListMemberLoans;
use App\Actions\ListMemberReservations;
use App\Enums\ReservationStatus;
use App\Http\Resources\LoanResource;
use App\Http\Resources\ReservationResource;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /** @var list<string> */
    public const array TABS = ['loans', 'reservations'];

    /**
     * The member's profile: their loans or their reservations, one tab at a time.
     */
    public function show(Request $request, ListMemberLoans $listMemberLoans, ListMemberReservations $listMemberReservations): Response
    {
        Gate::authorize('viewOwn', Loan::class);
        Gate::authorize('viewAny', Reservation::class);

        /** @var User $member */
        $member = $request->user();
        $tab = in_array($request->string('tab')->value(), self::TABS, true) ? $request->string('tab')->value() : 'loans';

        $props = [
            'member' => [
                'full_name' => $member->full_name,
                'email' => $member->email,
                'card_number' => $member->card_number,
            ],
            'summary' => [
                'open_loans' => $member->loans()->open()->count(),
                'overdue_loans' => $member->loans()->overdue()->count(),
                'active_reservations' => $member->reservations()->whereIn('status', ReservationStatus::active())->count(),
            ],
            'tab' => $tab,
        ];

        if ($tab === 'loans') {
            // Appended page by page by "Show more".
            $props['loans'] = Inertia::scroll(fn () => LoanResource::collection($listMemberLoans->handle($member)));
        } else {
            $props['reservations'] = Inertia::scroll(fn () => ReservationResource::collection($listMemberReservations->handle($member)));
        }

        return Inertia::render('profile/show', $props);
    }
}
