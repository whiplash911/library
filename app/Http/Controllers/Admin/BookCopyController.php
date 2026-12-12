<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AddBookCopy;
use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class BookCopyController extends Controller
{
    /**
     * Add a free copy of the book, then show the book again.
     */
    public function store(Book $book, AddBookCopy $addBookCopy): RedirectResponse
    {
        Gate::authorize('update', $book);

        $addBookCopy->handle($book);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('A copy was added.')]);

        return to_route('admin.books.edit', $book);
    }
}
