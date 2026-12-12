<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\LendBooks;
use App\Actions\ListAdminLoans;
use App\Http\Controllers\Admin\LoanController as AdminLoanController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLoanRequest;
use App\Http\Resources\AdminLoanResource;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class LoanController extends Controller
{
    /**
     * List every member's loans.
     *
     * Newest first, 25 a page. Filter by `member` (name, email or card number),
     * `status` (`on_loan`, `overdue` or `returned`), and `from`/`to` (`Y-m-d`,
     * the day the loan was made, inclusive). Admins only.
     */
    public function index(Request $request, ListAdminLoans $listAdminLoans): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Loan::class);

        return AdminLoanResource::collection($listAdminLoans->handle(AdminLoanController::filtersFrom($request)));
    }

    /**
     * Lend books to a member.
     *
     * Lends one copy on the shelf of each book, up to five books. Refused when a
     * book has no copy on the shelf or the member already has the most open
     * loans allowed. `due_on` defaults to a month from today. Admins only.
     *
     * @status 201
     */
    public function store(StoreLoanRequest $request, LendBooks $lendBooks): JsonResponse
    {
        /** @var User $staff */
        $staff = $request->user();
        $loan = $lendBooks->handle($request->member(), $request->books(), $request->dueOn(), $staff);

        return AdminLoanResource::make($this->withDetails($loan))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a loan, with its member and books. Admins only.
     */
    public function show(Loan $loan): AdminLoanResource
    {
        Gate::authorize('view', $loan);

        return AdminLoanResource::make($this->withDetails($loan));
    }

    /**
     * Load what `AdminLoanResource` needs.
     */
    private function withDetails(Loan $loan): Loan
    {
        return $loan->load(['member', 'lender', 'items.copy.book.authors:id,name']);
    }
}
