<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\MarkCopyLost;
use App\Http\Controllers\Controller;
use App\Http\Resources\BookCopyResource;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Support\Facades\Gate;

class LostBookCopyController extends Controller
{
    /**
     * Mark a copy as lost.
     *
     * The copy stays for the records but no longer counts towards the book's
     * copies. A copy that is already lost is rejected on `status`. Admins only.
     */
    public function __invoke(Book $book, BookCopy $copy, MarkCopyLost $markCopyLost): BookCopyResource
    {
        Gate::authorize('update', $book);

        return BookCopyResource::make($markCopyLost->handle($copy));
    }
}
