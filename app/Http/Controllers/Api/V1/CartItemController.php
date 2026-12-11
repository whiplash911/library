<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\AddBookToCart;
use App\Actions\RemoveBookFromCart;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CartItemController extends Controller
{
    /**
     * Add a book to the cart.
     *
     * Starts a cart if the member has none. Adding a book that is already in
     * the cart is allowed and changes nothing. Refused if the library has no
     * copies to lend, if the member has already reserved the book, or if the
     * member's reservations plus cart would exceed the limit
     * (`limits.max_books`). Keeps the cart for another 24 hours. Members only.
     */
    public function store(AddCartItemRequest $request, AddBookToCart $addBookToCart): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $book = Book::query()->findOrFail($request->integer('book_id'));

        // Always 200: a new cart is a side effect, not the resource being created.
        return CartResource::forCart($addBookToCart->handle($user, $book))
            ->response()
            ->setStatusCode(200);
    }

    /**
     * Remove a book from the cart.
     *
     * Removing a book that isn't in the cart changes nothing. Keeps the cart
     * for another 24 hours. Members only.
     */
    public function destroy(Request $request, Book $book, RemoveBookFromCart $removeBookFromCart): CartResource
    {
        Gate::authorize('create', Reservation::class);

        /** @var User $user */
        $user = $request->user();

        return CartResource::forCart($removeBookFromCart->handle($user, $book));
    }
}
