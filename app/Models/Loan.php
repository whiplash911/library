<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Carbon\CarbonImmutable;
use Database\Factories\LoanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Copies a member took home, and when they are due back.
 *
 * Made by staff at the desk, or when a reservation is completed. Each book is
 * returned on its own (`LoanItem`); the loan is returned once none is out.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $reservation_id
 * @property int|null $lent_by
 * @property CarbonImmutable $due_on
 * @property CarbonImmutable|null $returned_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['user_id', 'reservation_id', 'lent_by', 'due_on'])]
class Loan extends Model
{
    /** @use HasFactory<LoanFactory> */
    use HasFactory;

    /** The most books one loan may hold. */
    public const int MAX_BOOKS = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'returned_at' => 'datetime',
        ];
    }

    /**
     * Today, by the library's clock.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now(config()->string('library.timezone'))->startOfDay();
    }

    /**
     * The return date a new loan gets: a month from today.
     */
    public static function defaultDueOn(): CarbonImmutable
    {
        return self::today()->addMonthNoOverflow();
    }

    /**
     * The member who has the books.
     *
     * @return BelongsTo<User, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The staff member who handed the books over.
     *
     * @return BelongsTo<User, $this>
     */
    public function lender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lent_by');
    }

    /**
     * The reservation the loan came from, if any.
     *
     * @return BelongsTo<Reservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    /**
     * The copies, in the order they were lent.
     *
     * @return HasMany<LoanItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LoanItem::class)->orderBy('id');
    }

    public function status(): LoanStatus
    {
        return match (true) {
            $this->returned_at !== null => LoanStatus::Returned,
            $this->due_on->lt(self::today()->toDateString()) => LoanStatus::Overdue,
            default => LoanStatus::OnLoan,
        };
    }

    /**
     * Loans with a book still out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('returned_at');
    }

    /**
     * Open loans past their return date.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->whereNull('returned_at')->whereDate('due_on', '<', self::today()->toDateString());
    }

    /**
     * Open loans not yet past their return date.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onTime(Builder $query): void
    {
        $query->whereNull('returned_at')->whereDate('due_on', '>=', self::today()->toDateString());
    }

    /**
     * Loans with every book back.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function returned(Builder $query): void
    {
        $query->whereNotNull('returned_at');
    }
}
