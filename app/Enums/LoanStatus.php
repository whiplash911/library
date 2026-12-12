<?php

namespace App\Enums;

/**
 * Where a loan stands. Worked out from its dates, never stored.
 */
enum LoanStatus: string
{
    /** At least one book is still out, and the return date hasn't passed. */
    case OnLoan = 'on_loan';

    /** At least one book is still out after the return date. */
    case Overdue = 'overdue';

    /** Every book came back (or was lost). */
    case Returned = 'returned';

    /**
     * The status's name in English, which is also its translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::OnLoan => 'Out on loan',
            self::Overdue => 'Late',
            self::Returned => 'Returned',
        };
    }
}
