<?php

namespace App\Actions;

use App\Models\Author;
use Illuminate\Database\Eloquent\Collection;

/**
 * Find authors by name, for choosing a book's authors.
 */
class SearchAuthors
{
    /** The most authors one search returns. */
    public const int LIMIT = 20;

    /**
     * Authors whose name contains the search, alphabetically; the first
     * authors alphabetically when the search is empty.
     *
     * @return Collection<int, Author>
     */
    public function handle(string $search): Collection
    {
        $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search));

        return Author::query()
            ->select(['id', 'name'])
            ->when($search !== '', fn ($authors) => $authors->whereLike('name', "%{$search}%"))
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get();
    }
}
