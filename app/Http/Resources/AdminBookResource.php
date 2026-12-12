<?php

namespace App\Http\Resources;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A catalogue record as staff see it. Needs `authors` and `genres` loaded, and
 * the `copies_total` and `copies_available` counts (see `ListAdminBooks`).
 *
 * @mixin Book
 *
 * @property-read int $copies_total
 * @property-read int $copies_available
 */
class AdminBookResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            /** In credit order. */
            'authors' => AuthorResource::collection($this->authors)->resolve($request),
            'genres' => GenreResource::collection($this->genres)->resolve($request),
            /** ISBN-10 or ISBN-13, digits only (an ISBN-10 may end in X). */
            'isbn' => $this->isbn,
            'publisher' => $this->publisher,
            'published_year' => $this->published_year,
            'pages' => $this->pages,
            /** `bg`, `en` or `other`. */
            'language' => $this->language,
            'description' => $this->description,
            'cover_url' => $this->cover_url,
            /** Copies the library holds: free or on loan. Lost copies aren't counted. */
            'copies_total' => (int) $this->copies_total,
            /** Free copies, on the shelf and ready to lend. */
            'copies_available' => (int) $this->copies_available,
            'added_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
