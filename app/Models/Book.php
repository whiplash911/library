<?php

namespace App\Models;

use App\Enums\CopyStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A catalogue record: one physical book, in one language.
 *
 * The library lends physical copies of it (`copies`). `created_at` is when the
 * record was added to the catalogue.
 *
 * @property int $id
 * @property string $title
 * @property string|null $isbn
 * @property string $language
 * @property string|null $publisher
 * @property int|null $published_year
 * @property int|null $pages
 * @property string|null $description
 * @property string|null $cover_image Path under `public/`.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string|null $cover_url
 */
#[Fillable(['title', 'isbn', 'language', 'publisher', 'published_year', 'pages', 'description', 'cover_image'])]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_year' => 'integer',
            'pages' => 'integer',
        ];
    }

    /**
     * Authors in credit order.
     *
     * @return BelongsToMany<Author, $this>
     */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class)->withPivot('position')->orderByPivot('position');
    }

    /**
     * @return BelongsToMany<Genre, $this>
     */
    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    /**
     * @return HasMany<BookCopy, $this>
     */
    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    /**
     * Reservations that include this book.
     *
     * @return BelongsToMany<Reservation, $this>
     */
    public function reservations(): BelongsToMany
    {
        return $this->belongsToMany(Reservation::class, 'reservation_items')->withTimestamps();
    }

    /**
     * Copies on the shelf that can be lent now.
     *
     * @return HasMany<BookCopy, $this>
     */
    public function availableCopies(): HasMany
    {
        return $this->copies()->where('status', CopyStatus::Free);
    }

    /**
     * Copies the library still holds: free or on loan. Lost copies are kept
     * for the records but not counted.
     *
     * @return HasMany<BookCopy, $this>
     */
    public function countedCopies(): HasMany
    {
        return $this->copies()->where('status', '!=', CopyStatus::Lost);
    }

    /**
     * Load what the catalogue shows for a book: authors, genres and the number
     * of free copies as `copies_available`.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withCatalogueDetails(Builder $query): void
    {
        $query
            ->with(['authors:id,name', 'genres:id,slug'])
            ->withCount('availableCopies as copies_available');
    }

    /**
     * Public URL of the cover image.
     *
     * @return Attribute<string|null, never>
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->cover_image !== null ? asset($this->cover_image) : null);
    }
}
