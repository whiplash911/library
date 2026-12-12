<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\ReservationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A member's request to pick up one or more books at the front desk.
 *
 * It is for catalogue records, not particular copies. `created_at` is when it
 * was placed; each status has its own timestamp.
 *
 * @property int $id
 * @property int $user_id
 * @property ReservationStatus $status
 * @property CarbonImmutable|null $ready_at
 * @property CarbonImmutable|null $pickup_by
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['status'])]
class Reservation extends Model
{
    /** @use HasFactory<ReservationFactory> */
    use HasFactory;

    /** The most books one reservation (or the cart that becomes one) may hold. */
    public const int MAX_BOOKS = 5;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ReservationStatus::class,
            'ready_at' => 'datetime',
            'pickup_by' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * The member who placed the reservation.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ReservationItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ReservationItem::class);
    }

    /**
     * The reserved books, in the order they were added.
     *
     * @return BelongsToMany<Book, $this>
     */
    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'reservation_items')
            ->withTimestamps()
            ->orderBy('reservation_items.id');
    }

    /**
     * The loan made when the reservation was completed.
     *
     * @return HasOne<Loan, $this>
     */
    public function loan(): HasOne
    {
        return $this->hasOne(Loan::class);
    }

    /**
     * The end of the last pick-up day for a reservation set aside at `$readyAt`,
     * by the library's clock, returned in UTC for storage.
     */
    public static function pickupDeadline(CarbonInterface $readyAt): CarbonImmutable
    {
        return CarbonImmutable::instance($readyAt)
            ->setTimezone(config()->string('library.timezone'))
            ->addDays(config()->integer('library.pickup_days'))
            ->endOfDay()
            ->utc();
    }

    /**
     * Reservations that still hold a place (pending or ready).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereIn('status', ReservationStatus::active());
    }
}
