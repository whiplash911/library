<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\ListMemberLoans;
use App\Http\Controllers\Controller;
use App\Http\Resources\LoanResource;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class LoanController extends Controller
{
    /**
     * List the member's loans.
     *
     * Open loans first, soonest return date first, then returned ones, newest
     * first; 10 a page. Each loan lists its books and whether each is back.
     */
    public function index(Request $request, ListMemberLoans $listMemberLoans): AnonymousResourceCollection
    {
        Gate::authorize('viewOwn', Loan::class);

        /** @var User $member */
        $member = $request->user();

        return LoanResource::collection($listMemberLoans->handle($member));
    }
}
