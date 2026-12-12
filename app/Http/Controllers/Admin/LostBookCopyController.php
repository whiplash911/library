<?php

namespace App\Http\Controllers\Admin;

use App\Actions\MarkCopyLost;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class LostBookCopyController extends Controller
{
    /**
     * Mark a copy of the book as lost, then show the book again.
     */
    public function __invoke(Book $book, BookCopy $copy, MarkCopyLost $markCopyLost): RedirectResponse
    {
        Gate::authorize('update', $book);

        $markCopyLost->handle($copy);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Copy #:id was marked as lost.', ['id' => $copy->id])]);

        return to_route('admin.books.edit', $book);
    }
}
