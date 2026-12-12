<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SearchLendableBooks;
use App\Actions\SearchMembers;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * The searches behind the "New loan" form's member and book pickers.
 */
class LoanLookupController extends Controller
{
    /**
     * Members who may borrow, by name, email or card number.
     */
    public function members(Request $request, SearchMembers $searchMembers): JsonResponse
    {
        Gate::authorize('create', Loan::class);

        $search = $request->string('search')->trim()->limit(100, '')->value();

        return response()->json([
            'data' => $searchMembers->handle($search)->map(fn (User $member): array => [
                'id' => $member->id,
                'full_name' => $member->full_name,
                'email' => $member->email,
                'card_number' => $member->card_number,
            ])->all(),
        ]);
    }

    /**
     * Books with a copy on the shelf, by title, author or ISBN.
     */
    public function books(Request $request, SearchLendableBooks $searchLendableBooks): JsonResponse
    {
        Gate::authorize('create', Loan::class);

        $search = $request->string('search')->trim()->limit(100, '')->value();

        return response()->json([
            'data' => $searchLendableBooks->handle($search)->map(fn (Book $book): array => [
                'id' => $book->id,
                'title' => $book->title,
                'authors' => $book->authors->pluck('name')->all(),
                'published_year' => $book->published_year,
                'copies_available' => (int) $book->getAttribute('copies_available'),
            ])->all(),
        ]);
    }
}
