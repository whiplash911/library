<?php

namespace App\Models;

use App\Enums\CopyStatus;
use Carbon\CarbonImmutable;
use Database\Factories\BookCopyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A physical item the library lends.
 *
 * @property int $id
 * @property int $book_id
 * @property CopyStatus $status
 * @property CarbonImmutable|null $acquired_on
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['status', 'acquired_on'])]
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

    /**
     * The loan item the copy is out on, if it is on loan.
     *
     * @return HasOne<LoanItem, $this>
     */
    public function currentLoanItem(): HasOne
    {
        return $this->hasOne(LoanItem::class)->whereNull('returned_at')->whereNull('lost_at')->latestOfMany();
    }
}
