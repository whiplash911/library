<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\LoanItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One copy in a loan. It is out until it is returned or marked lost.
 *
 * @property int $id
 * @property int $loan_id
 * @property int $book_copy_id
 * @property CarbonImmutable|null $returned_at
 * @property CarbonImmutable|null $lost_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['book_copy_id'])]
class LoanItem extends Model
{
    /** @use HasFactory<LoanItemFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
            'lost_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Loan, $this>
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    /**
     * @return BelongsTo<BookCopy, $this>
     */
    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function isOut(): bool
    {
        return $this->returned_at === null && $this->lost_at === null;
    }

    /**
     * `on_loan`, `returned` or `lost`.
     */
    public function state(): string
    {
        return match (true) {
            $this->lost_at !== null => 'lost',
            $this->returned_at !== null => 'returned',
            default => 'on_loan',
        };
    }

    /**
     * Copies still out with the member.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function out(Builder $query): void
    {
        $query->whereNull('returned_at')->whereNull('lost_at');
    }
}
