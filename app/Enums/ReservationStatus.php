<?php

namespace App\Enums;

/**
 * Where a reservation is in the pick-up process.
 */
enum ReservationStatus: string
{
    /** Placed by the member; staff haven't set the books aside yet. */
    case Pending = 'pending';

    /** The books are waiting at the front desk until `pickup_by`. */
    case Ready = 'ready';

    /** The member picked the books up. */
    case Completed = 'completed';

    /** Cancelled by the member or by staff (including when not picked up in time). */
    case Cancelled = 'cancelled';

    /**
     * Statuses that still hold a place: their books count towards the member's limit.
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Pending, self::Ready];
    }

    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }

    /**
     * The statuses staff can move a reservation to from this one.
     *
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Ready, self::Completed, self::Cancelled],
            self::Ready => [self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canMoveTo(self $status): bool
    {
        return in_array($status, $this->allowedNext(), true);
    }

    /**
     * The status's name in English, which is also its translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Ready => 'Ready for pick-up',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }
}
