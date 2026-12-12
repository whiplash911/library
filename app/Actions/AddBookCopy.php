<?php

namespace App\Actions;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;

/**
 * Staff add one more copy of a book to the shelf.
 */
class AddBookCopy
{
    /**
     * Add a free copy, acquired today.
     */
    public function handle(Book $book): BookCopy
    {
        return $book->copies()->create([
            'status' => CopyStatus::Free,
            'acquired_on' => today(),
        ]);
    }
}
