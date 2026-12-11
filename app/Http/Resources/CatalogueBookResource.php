<?php

namespace App\Http\Resources;

use App\Models\Author;
use App\Models\Book;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A book as the catalogue lists it. Expects `authors`, `genres` and
 * `copies_available` to be loaded (see `ListCatalogueBooks`).
 *
 * @mixin Book
 *
 * @property-read int $copies_available
 */
class CatalogueBookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array{id: int, title: string, author: string, genre: string|null, format: string, language: string, cover_url: string|null, added_at: string|null, copies_available: int}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            /** All authors in credit order, comma-separated. */
            'author' => $this->authors->map(fn (Author $author): string => $author->name)->join(', '),
            'genre' => $this->genres->map(fn (Genre $genre): string => $genre->slug)->first(),
            'format' => $this->format->value,
            'language' => $this->language,
            'cover_url' => $this->cover_url,
            'added_at' => $this->created_at?->toIso8601String(),
            'copies_available' => (int) $this->copies_available,
        ];
    }
}
