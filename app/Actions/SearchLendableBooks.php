<?php

namespace App\Actions;

use App\Models\Book;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Find books that can be lent now, for choosing a loan's books.
 */
class SearchLendableBooks
{
    /** The most books one search returns. */
    public const int LIMIT = 10;

    /**
     * Books with a free copy whose title, author or ISBN matches, by title.
     * Each comes with its authors and `copies_available`.
     *
     * @return Collection<int, Book>
     */
    public function handle(string $search): Collection
    {
        $search = trim($search);
        $like = '%'.addcslashes($search, '\\%_').'%';
        $isbn = preg_replace('/[\s-]/', '', $search) ?? '';

        return Book::query()
            ->select(['id', 'title', 'published_year'])
            ->with('authors:id,name')
            ->withCount('availableCopies as copies_available')
            ->whereHas('availableCopies')
            ->when($search !== '', fn (Builder $books) => $books->where(fn (Builder $matches) => $matches
                ->whereLike('title', $like)
                ->orWhereHas('authors', fn (Builder $authors) => $authors->whereLike('name', $like))
                ->when(preg_match('/^\d+X?$/i', $isbn) === 1, fn (Builder $byIsbn) => $byIsbn->orWhereLike('isbn', '%'.strtoupper($isbn).'%'))))
            ->orderBy('title')
            ->limit(self::LIMIT)
            ->get();
    }
}
