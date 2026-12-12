<?php

namespace App\Actions;

use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * List catalogue records for staff, newest first, a page at a time.
 */
class ListAdminBooks
{
    /** Books per page. */
    public const int PER_PAGE = 10;

    /**
     * Each book comes with its authors and genres, `copies_total` (free and on
     * loan; lost copies aren't counted) and `copies_available` (free).
     *
     * @return LengthAwarePaginator<int, Book>
     */
    public function handle(string $search): LengthAwarePaginator
    {
        return Book::query()
            ->with(['authors:id,name', 'genres:id,slug,name'])
            ->withCount(['countedCopies as copies_total', 'availableCopies as copies_available'])
            ->when($search !== '', fn (Builder $books) => $this->search($books, $search))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * Books whose title or an author's name contains the search, or whose ISBN
     * contains it once hyphens and spaces are ignored.
     *
     * @param  Builder<Book>  $books
     */
    private function search(Builder $books, string $search): void
    {
        $text = "%{$this->escapeLike($search)}%";
        $isbn = strtoupper((string) preg_replace('/[\s-]+/', '', $search));

        $books->where(fn (Builder $matches) => $matches
            ->whereLike('title', $text)
            ->orWhereHas('authors', fn (Builder $authors) => $authors->whereLike('name', $text))
            ->when(preg_match('/^\d+X?$/', $isbn) === 1, fn (Builder $matches) => $matches->orWhereLike('isbn', "%{$isbn}%")));
    }

    /**
     * Treat `%`, `_` and `\` in the search text literally.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
