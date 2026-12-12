<?php

namespace App\Actions;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\Reservation;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lend books to a member: one free copy of each goes out with them.
 *
 * Used at the desk and when a reservation is completed. A member may have
 * `library.max_loans` open loans, each with up to `Loan::MAX_BOOKS` books.
 */
class LendBooks
{
    /**
     * @param  Collection<int, Book>  $books
     *
     * @throws ValidationException
     */
    public function handle(User $member, Collection $books, CarbonImmutable $dueOn, User $staff, ?Reservation $reservation = null): Loan
    {
        return DB::transaction(function () use ($member, $books, $dueOn, $staff, $reservation): Loan {
            if (! User::query()->active()->whereKey($member->id)->exists()) {
                throw ValidationException::withMessages([
                    'member_id' => __('Only registered members who can log in may borrow books.'),
                ]);
            }

            if ($books->isEmpty() || $books->count() > Loan::MAX_BOOKS || $books->pluck('id')->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'book_ids' => __('Choose from 1 to :max different books.', ['max' => Loan::MAX_BOOKS]),
                ]);
            }

            $openLoans = $member->loans()->open()->lockForUpdate()->count();

            if ($openLoans >= config()->integer('library.max_loans')) {
                throw ValidationException::withMessages([
                    'member_id' => __(':name already has :count open loans, the most allowed.', [
                        'name' => $member->full_name,
                        'count' => $openLoans,
                    ]),
                ]);
            }

            $copies = $books->map(function (Book $book): BookCopy {
                $copy = $book->availableCopies()->orderBy('id')->lockForUpdate()->first();

                if ($copy === null) {
                    throw ValidationException::withMessages([
                        'book_ids' => __('“:title” has no copy on the shelf.', ['title' => $book->title]),
                    ]);
                }

                return $copy;
            });

            $loan = Loan::query()->create([
                'user_id' => $member->id,
                'reservation_id' => $reservation?->id,
                'lent_by' => $staff->id,
                'due_on' => $dueOn->toDateString(),
            ]);

            foreach ($copies as $copy) {
                $copy->forceFill(['status' => CopyStatus::Circulating])->save();
                $loan->items()->create(['book_copy_id' => $copy->id]);
            }

            return $loan;
        });
    }
}
