<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\ReturnLoanItem;
use App\Http\Controllers\Controller;
use App\Http\Resources\AdminLoanResource;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Support\Facades\Gate;

class ReturnedLoanItemController extends Controller
{
    /**
     * Return one book of a loan.
     *
     * Its copy goes back on the shelf; the loan is returned once no book is
     * out. A book already returned or lost is rejected on `item`. Admins only.
     */
    public function __invoke(Loan $loan, LoanItem $item, ReturnLoanItem $returnLoanItem): AdminLoanResource
    {
        Gate::authorize('update', $loan);

        $returnLoanItem->handle($item);

        return AdminLoanResource::make($loan->refresh()->load(['member', 'lender', 'items.copy.book.authors:id,name']));
    }
}
