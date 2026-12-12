<?php

namespace App\Actions;

use App\Enums\CopyStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Add a book to the catalogue, or change a book's details.
 *
 * Authors and genres are given in order as an existing id or a new name; new
 * ones are added to the catalogue. Copies are only made when a book is added.
 *
 * @phpstan-type Credit array{id?: int|null, name?: string|null}
 * @phpstan-type BookDetails array{
 *     title: string,
 *     authors: list<Credit>,
 *     genres?: list<Credit>|null,
 *     isbn?: string|null,
 *     publisher?: string|null,
 *     published_year?: int|null,
 *     pages?: int|null,
 *     language: string,
 *     description?: string|null,
 *     cover?: UploadedFile|null,
 *     remove_cover?: bool|null,
 *     quantity?: int|null,
 * }
 */
class SaveBook
{
    /** Folder on the `public` disk that uploaded covers are stored in. */
    public const string COVER_FOLDER = 'covers';

    /**
     * @param  BookDetails  $details
     * @param  Book|null  $book  The book to change; a new book when null.
     */
    public function handle(array $details, ?Book $book = null): Book
    {
        $book ??= new Book;
        $isNew = ! $book->exists;
        $previousCover = $book->cover_image;
        $newCover = isset($details['cover']) ? $this->storeCover($details['cover']) : null;

        try {
            DB::transaction(function () use ($book, $details, $isNew, $newCover): void {
                $book->fill([
                    'title' => $details['title'],
                    'isbn' => $details['isbn'] ?? null,
                    'publisher' => $details['publisher'] ?? null,
                    'published_year' => $details['published_year'] ?? null,
                    'pages' => $details['pages'] ?? null,
                    'language' => $details['language'],
                    'description' => $details['description'] ?? null,
                ]);

                if ($newCover !== null) {
                    $book->cover_image = $newCover;
                } elseif ($details['remove_cover'] ?? false) {
                    $book->cover_image = null;
                }

                $book->save();

                $book->authors()->sync($this->authorPositions($details['authors']));
                $book->genres()->sync($this->genreIds($details['genres'] ?? []));

                if ($isNew) {
                    $book->copies()->createMany(array_fill(0, (int) ($details['quantity'] ?? 1), [
                        'status' => CopyStatus::Free,
                        'acquired_on' => today(),
                    ]));
                }
            });
        } catch (Throwable $exception) {
            $this->deleteCover($newCover);

            throw $exception;
        }

        if ($previousCover !== $book->cover_image) {
            $this->deleteCover($previousCover);
        }

        return $book;
    }

    /**
     * Store an uploaded cover under a generated name, returning its path under `public/`.
     */
    private function storeCover(UploadedFile $cover): string
    {
        return 'storage/'.$cover->store(self::COVER_FOLDER, 'public');
    }

    /**
     * Delete a cover that was uploaded; dummy covers in `public/images` stay.
     */
    private function deleteCover(?string $cover): void
    {
        $prefix = 'storage/'.self::COVER_FOLDER.'/';

        if ($cover !== null && str_starts_with($cover, $prefix)) {
            Storage::disk('public')->delete(Str::after($cover, 'storage/'));
        }
    }

    /**
     * Author ids with their credit position, adding authors given by name.
     *
     * @param  list<Credit>  $authors
     * @return array<int, array{position: int}>
     */
    private function authorPositions(array $authors): array
    {
        $positions = [];

        foreach ($authors as $author) {
            $id = (int) ($author['id'] ?? 0) ?: Author::query()->firstOrCreate(['name' => trim($author['name'] ?? '')])->id;
            $positions[$id] ??= ['position' => count($positions)];
        }

        return $positions;
    }

    /**
     * Genre ids, adding genres given by name.
     *
     * @param  list<Credit>  $genres
     * @return list<int>
     */
    private function genreIds(array $genres): array
    {
        $ids = [];

        foreach ($genres as $genre) {
            if (isset($genre['id'])) {
                $ids[] = (int) $genre['id'];

                continue;
            }

            $name = trim($genre['name'] ?? '');
            $ids[] = Genre::query()->firstOrCreate(['slug' => Str::limit(Str::slug($name), 64, '')], ['name' => $name])->id;
        }

        return array_values(array_unique($ids));
    }
}
