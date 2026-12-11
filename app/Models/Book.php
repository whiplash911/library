<?php

namespace App\Models;

use App\Enums\BookFormat;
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
 * A catalogue record: one title in one language and format.
 *
 * The library lends physical copies of it (`copies`). `created_at` is when the
 * record was added to the catalogue.
 *
 * @property int $id
 * @property string $title
 * @property string|null $isbn
 * @property string $language
 * @property BookFormat $format
 * @property string|null $publisher
 * @property int|null $published_year
 * @property int|null $pages
 * @property string|null $description
 * @property string|null $cover_image Path under `public/`.
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string|null $cover_url
 */
#[Fillable(['title', 'isbn', 'language', 'format', 'publisher', 'published_year', 'pages', 'description', 'cover_image'])]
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
            'format' => BookFormat::class,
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
     * Copies that are part of the lending collection.
     *
     * @return HasMany<BookCopy, $this>
     */
    public function circulatingCopies(): HasMany
    {
        return $this->copies()->where('status', CopyStatus::Circulating);
    }

    /**
     * Load what the catalogue shows for a book: authors, genres and the number
     * of circulating copies as `copies_available`.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withCatalogueDetails(Builder $query): void
    {
        $query
            ->with(['authors:id,name', 'genres:id,slug'])
            ->withCount('circulatingCopies as copies_available');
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
