<?php

namespace App\Actions;

use App\Models\Loan;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * A member's own loans: open ones first, soonest return date first (so overdue
 * loans lead), then returned ones, newest first.
 */
class ListMemberLoans
{
    public const int PER_PAGE = 10;

    /**
     * @return LengthAwarePaginator<int, Loan>
     */
    public function handle(User $member): LengthAwarePaginator
    {
        return $member->loans()
            ->with(['items.copy.book' => fn ($books) => $books->withCatalogueDetails()])
            ->orderByRaw('case when returned_at is null then 0 else 1 end')
            ->orderByRaw('case when returned_at is null then due_on end')
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE);
    }
}
