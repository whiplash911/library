<?php

namespace App\Http\Controllers\Admin;

use App\Actions\LendBooks;
use App\Actions\ListAdminLoans;
use App\Enums\LoanStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreLoanRequest;
use App\Http\Resources\AdminLoanResource;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    /**
     * Every member's loans, newest first, with member, status and date filters.
     */
    public function index(Request $request, ListAdminLoans $listAdminLoans): Response
    {
        Gate::authorize('viewAny', Loan::class);

        $filters = self::filtersFrom($request);
        $loans = $listAdminLoans->handle($filters);

        return Inertia::render('admin/loans/index', [
            // Appended page by page by the "Show more" button.
            'loans' => Inertia::scroll(fn () => AdminLoanResource::collection($loans)),
            'total' => $loans->total(),
            'filters' => $filters,
            'statuses' => self::statusOptions(),
        ]);
    }

    /**
     * The form to lend books at the desk.
     */
    public function create(): Response
    {
        Gate::authorize('create', Loan::class);

        $today = Loan::today();

        return Inertia::render('admin/loans/create', [
            'defaultDueOn' => Loan::defaultDueOn()->toDateString(),
            'minDueOn' => $today->addDay()->toDateString(),
            'maxDueOn' => $today->addYear()->toDateString(),
            'maxBooks' => Loan::MAX_BOOKS,
        ]);
    }

    /**
     * Lend the chosen books, then show the new loan.
     */
    public function store(StoreLoanRequest $request, LendBooks $lendBooks): RedirectResponse
    {
        /** @var User $staff */
        $staff = $request->user();
        $loan = $lendBooks->handle($request->member(), $request->books(), $request->dueOn(), $staff);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Loan #:id was made.', ['id' => $loan->id])]);

        return to_route('admin.loans.show', $loan);
    }

    /**
     * One loan: its member, dates and books.
     */
    public function show(Request $request, Loan $loan): Response
    {
        Gate::authorize('view', $loan);

        $loan->load(['member', 'lender', 'items.copy.book.authors:id,name']);

        return Inertia::render('admin/loans/show', [
            'loan' => AdminLoanResource::make($loan)->resolve($request),
        ]);
    }

    /**
     * Read the filters from the query string. Unknown values fall back to
     * "no filter" so a stale or hand-edited link still shows the list.
     *
     * @return array{member: string, status: string|null, from: string|null, to: string|null}
     */
    public static function filtersFrom(Request $request): array
    {
        $date = function (string $key) use ($request): ?string {
            $value = $request->string($key)->value();

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 && strtotime($value) !== false ? $value : null;
        };

        return [
            'member' => $request->string('member')->trim()->limit(100, '')->value(),
            'status' => LoanStatus::tryFrom($request->string('status')->value())?->value,
            'from' => $date('from'),
            'to' => $date('to'),
        ];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private static function statusOptions(): array
    {
        return array_map(function (LoanStatus $status): array {
            $label = __($status->label());

            return ['value' => $status->value, 'label' => is_string($label) ? $label : $status->label()];
        }, LoanStatus::cases());
    }
}
