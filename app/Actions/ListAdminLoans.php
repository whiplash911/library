<?php

namespace App\Actions;

use App\Enums\LoanStatus;
use App\Models\Loan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Every loan, as staff see it.
 *
 * @phpstan-type AdminLoanFilters array{member: string, status: string|null, from: string|null, to: string|null}
 */
class ListAdminLoans
{
    /** Loans per page. */
    public const int PER_PAGE = 25;

    /**
     * Newest first, each with its member and its books.
     *
     * @param  AdminLoanFilters  $filters  `from` and `to` are `Y-m-d` days on the library's clock, inclusive, matched against when the loan was made.
     * @return LengthAwarePaginator<int, Loan>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        $timezone = config()->string('library.timezone');

        return Loan::query()
            ->with(['member', 'items.copy.book:id,title'])
            ->when(trim($filters['member']) !== '', fn (Builder $loans) => $loans->whereHas('member', fn (Builder $members) => $members->matching($filters['member'])))
            ->when($filters['status'], fn (Builder $loans, string $status) => match (LoanStatus::from($status)) {
                LoanStatus::OnLoan => $loans->onTime(),
                LoanStatus::Overdue => $loans->overdue(),
                LoanStatus::Returned => $loans->returned(),
            })
            ->when($filters['from'], fn (Builder $loans, string $from) => $loans->where('created_at', '>=', Carbon::parse($from, $timezone)->startOfDay()->utc()))
            ->when($filters['to'], fn (Builder $loans, string $to) => $loans->where('created_at', '<=', Carbon::parse($to, $timezone)->endOfDay()->utc()))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }
}
