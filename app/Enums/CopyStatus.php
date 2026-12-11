<?php

namespace App\Enums;

/**
 * The state of a physical copy. Whether a circulating copy is on loan or on
 * the shelf will come from loans, not from this status.
 */
enum CopyStatus: string
{
    /** In the collection and can be lent. */
    case Circulating = 'circulating';

    /** Temporarily out of circulation for repair. */
    case InRepair = 'in-repair';

    case Lost = 'lost';

    /** Permanently removed from the collection. */
    case Withdrawn = 'withdrawn';
}
