<?php

namespace App\Actions;

use App\Enums\CopyStatus;
use App\Models\BookCopy;
use App\Models\LoanItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff mark a copy as lost. It stays for the records but no longer counts
 * towards the book's copies. A copy out on a loan leaves that loan.
 */
class MarkCopyLost
{
    /**
     * @throws ValidationException
     */
    public function handle(BookCopy $copy): BookCopy
    {
        return DB::transaction(function () use ($copy): BookCopy {
            $copy = BookCopy::query()->whereKey($copy->id)->lockForUpdate()->firstOrFail();

            if ($copy->status === CopyStatus::Lost) {
                throw ValidationException::withMessages([
                    'status' => __('This copy is already marked as lost.'),
                ]);
            }

            $copy->forceFill(['status' => CopyStatus::Lost])->save();

            // A copy lost while on loan closes its place in the loan.
            $item = LoanItem::query()->where('book_copy_id', $copy->id)->out()->lockForUpdate()->first();

            if ($item !== null) {
                $item->forceFill(['lost_at' => now()])->save();
                ReturnLoanItem::closeLoanIfDone($item->loan_id);
            }

            return $copy;
        });
    }
}
