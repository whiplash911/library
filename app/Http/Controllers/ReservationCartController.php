<?php

namespace App\Http\Controllers;

use App\Actions\AddBookToCart;
use App\Actions\RemoveBookFromCart;
use App\Http\Requests\AddCartItemRequest;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReservationCartController extends Controller
{
    /**
     * Put a book in the member's reservation cart.
     */
    public function store(AddCartItemRequest $request, AddBookToCart $addBookToCart): RedirectResponse
    {
        /** @var User $member */
        $member = $request->user();
        $book = Book::query()->findOrFail($request->integer('book_id'));

        $addBookToCart->handle($member, $book);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('“:title” is in your reservation.', ['title' => $book->title])]);

        return back();
    }

    /**
     * Take a book out of the member's reservation cart.
     */
    public function destroy(Request $request, Book $book, RemoveBookFromCart $removeBookFromCart): RedirectResponse
    {
        Gate::authorize('create', Reservation::class);

        /** @var User $member */
        $member = $request->user();
        $removeBookFromCart->handle($member, $book);

        return back();
    }
}
