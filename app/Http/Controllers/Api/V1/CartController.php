<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\FindActiveCart;
use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The member's reservation cart: books to reserve in one go. The cart is kept
 * for 24 hours after its last change.
 */
class CartController extends Controller
{
    /**
     * Show the cart.
     *
     * Returns an empty cart if the member has none or it has expired. Members only.
     */
    public function show(Request $request, FindActiveCart $findActiveCart): CartResource
    {
        Gate::authorize('create', Reservation::class);

        /** @var User $user */
        $user = $request->user();

        return CartResource::forCart($findActiveCart->handle($user));
    }

    /**
     * Empty the cart.
     *
     * Members only.
     */
    public function destroy(Request $request): Response
    {
        Gate::authorize('create', Reservation::class);

        /** @var User $user */
        $user = $request->user();
        $user->cart()->delete();

        return response()->noContent();
    }
}
