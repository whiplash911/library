<?php

namespace App\Actions;

use App\Models\Author;
use App\Models\Book;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * List catalogue books for the given filters, newest first by default, a page at a time.
 *
 * @phpstan-type CatalogueFilters array{q: string, genre: string|null, language: string|null, added: string|null, available: bool, sort: string}
 */
class ListCatalogueBooks
{
    /** Genre filter values mapped to their English label (also the translation key). */
    public const array GENRES = [
        'fiction' => 'Fiction',
        'bulgarian-authors' => 'Bulgarian authors',
        'history' => 'History',
        'science' => 'Science',
        'children' => 'Children',
        'poetry' => 'Poetry',
    ];

    public const array LANGUAGES = [
        'bg' => 'Bulgarian',
        'en' => 'English',
        'other' => 'Other',
    ];

    public const array ADDED = [
        'week' => 'This week',
        'month' => 'This month',
    ];

    public const array SORTS = [
        'newest' => 'Newest first',
        'title' => 'Title A–Z',
        'author' => 'Author A–Z',
    ];

    /** Books per page. */
    public const int PER_PAGE = 24;

    /**
     * Each book comes with its authors, genres and `copies_available`: the
     * free copies, on the shelf and ready to lend.
     *
     * @param  CatalogueFilters  $filters
     * @return LengthAwarePaginator<int, Book>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        $search = $filters['q'];

        $books = Book::query()
            ->withCatalogueDetails()
            ->when($search !== '', fn (Builder $books) => $books->where(fn (Builder $matches) => $matches
                ->whereLike('title', "%{$this->escapeLike($search)}%")
                ->orWhereHas('authors', fn (Builder $authors) => $authors->whereLike('name', "%{$this->escapeLike($search)}%"))))
            ->when($filters['genre'], fn (Builder $books, string $genre) => $books->whereHas('genres', fn (Builder $genres) => $genres->where('slug', $genre)))
            ->when($filters['language'], fn (Builder $books, string $language) => $books->where('language', $language))
            ->when($filters['added'], fn (Builder $books, string $added) => $books->where('created_at', '>=', $added === 'week' ? now()->subWeek() : now()->subMonth()))
            ->when($filters['available'], fn (Builder $books) => $books->whereHas('availableCopies'));

        match ($filters['sort']) {
            'title' => $books->orderBy('title'),
            'author' => $books->orderBy($this->firstAuthorName()),
            default => $books->latest(),
        };

        return $books->orderBy('id')->paginate(self::PER_PAGE)->withQueryString();
    }

    /**
     * The name of a book's first credited author, for sorting by author.
     *
     * @return Builder<Author>
     */
    private function firstAuthorName(): Builder
    {
        return Author::query()
            ->select('authors.name')
            ->join('author_book', 'author_book.author_id', '=', 'authors.id')
            ->whereColumn('author_book.book_id', 'books.id')
            ->orderBy('author_book.position')
            ->limit(1);
    }

    /**
     * Treat `%`, `_` and `\` in the search text literally.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
