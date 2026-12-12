<?php

namespace App\Enums;

/**
 * The state of a physical copy.
 */
enum CopyStatus: string
{
    /** On the shelf and can be lent. */
    case Free = 'free';

    /** Out on loan. */
    case Circulating = 'circulating';

    /** Lost. Kept for the records, but no longer counted. */
    case Lost = 'lost';
}
