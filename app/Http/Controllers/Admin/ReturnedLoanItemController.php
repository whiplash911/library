<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReturnLoanItem;
use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\LoanItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReturnedLoanItemController extends Controller
{
    /**
     * Take one book back: its copy goes back on the shelf.
     */
    public function __invoke(Loan $loan, LoanItem $item, ReturnLoanItem $returnLoanItem): RedirectResponse
    {
        Gate::authorize('update', $loan);

        $returnLoanItem->handle($item);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The book was returned.')]);

        return to_route('admin.loans.show', $loan);
    }
}
