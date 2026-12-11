<?php

namespace App\Models;

use App\Enums\CopyStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A physical item the library lends, identified by its barcode.
 *
 * @property int $id
 * @property int $book_id
 * @property string $barcode
 * @property string|null $shelf_mark
 * @property CopyStatus $status
 * @property CarbonImmutable|null $acquired_on
 */
#[Fillable(['barcode', 'shelf_mark', 'status', 'acquired_on'])]
class BookCopy extends Model
{
    /** @use HasFactory<BookCopyFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => CopyStatus::class,
            'acquired_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
