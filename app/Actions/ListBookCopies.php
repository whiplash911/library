<?php

namespace App\Actions;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Collection;

/**
 * A book's copies, as staff manage them.
 */
class ListBookCopies
{
    /**
     * Every copy of the book: free ones first, then those on loan, then lost
     * ones; newest first within each. Copies on loan come with their loan and member.
     *
     * @return Collection<int, BookCopy>
     */
    public function handle(Book $book): Collection
    {
        return $book->copies()
            ->with('currentLoanItem.loan.member')
            ->orderByRaw('case status when ? then 0 when ? then 1 else 2 end', [
                CopyStatus::Free->value,
                CopyStatus::Circulating->value,
            ])
            ->latest()
            ->latest('id')
            ->get();
    }
}
