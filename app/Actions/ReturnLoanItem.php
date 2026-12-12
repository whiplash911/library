<?php

namespace App\Actions;

use App\Enums\CopyStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A member brings one book back: its copy goes back on the shelf, and the
 * loan is returned once no book is out.
 */
class ReturnLoanItem
{
    /**
     * @throws ValidationException
     */
    public function handle(LoanItem $item): LoanItem
    {
        return DB::transaction(function () use ($item): LoanItem {
            $item = LoanItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if (! $item->isOut()) {
                throw ValidationException::withMessages([
                    'item' => __('This book is no longer out on the loan.'),
                ]);
            }

            $item->forceFill(['returned_at' => now()])->save();
            BookCopy::query()->whereKey($item->book_copy_id)->update(['status' => CopyStatus::Free]);
            self::closeLoanIfDone($item->loan_id);

            return $item;
        });
    }

    /**
     * Mark the loan returned when none of its books is out any more.
     */
    public static function closeLoanIfDone(int $loanId): void
    {
        $stillOut = LoanItem::query()->where('loan_id', $loanId)->out()->exists();

        if (! $stillOut) {
            Loan::query()->whereKey($loanId)->whereNull('returned_at')->update(['returned_at' => now()]);
        }
    }
}
