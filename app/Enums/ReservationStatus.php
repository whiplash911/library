<?php

namespace App\Enums;

/**
 * Where a reservation is in the pick-up process.
 */
enum ReservationStatus: string
{
    /** Placed by the member; staff haven't set a copy aside yet. */
    case Pending = 'pending';

    /** A copy is waiting at the front desk until `pickup_by`. */
    case Ready = 'ready';

    /** The member picked the copy up. */
    case Collected = 'collected';

    /** Cancelled by the member or by staff. */
    case Cancelled = 'cancelled';

    /** Not picked up in time. */
    case Expired = 'expired';

    /**
     * Statuses that still hold a place: they count towards the member's limit.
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
}
