<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ReserveCartBooks;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CartCheckoutController extends Controller
{
    /**
     * Reserve every book in the cart.
     *
     * Creates one pending reservation holding every book and empties the cart. All or
     * nothing: if any book can no longer be reserved, nothing is reserved, the
     * cart is kept, and `errors.cart` lists every problem. Refused too when the
     * member already has the most open (pending or ready) reservations allowed.
     * Members only.
     *
     * @status 201
     */
    public function __invoke(Request $request, ReserveCartBooks $reserveCartBooks): JsonResponse
    {
        Gate::authorize('create', Reservation::class);

        /** @var User $user */
        $user = $request->user();
        $reservation = $reserveCartBooks->handle($user)
            ->load(['books' => fn ($books) => $books->withCatalogueDetails()]);

        return ReservationResource::make($reservation)
            ->response()
            ->setStatusCode(201);
    }
}
