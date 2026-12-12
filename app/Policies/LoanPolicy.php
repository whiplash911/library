<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Loan;
use App\Models\User;

class LoanPolicy
{
    /**
     * Determine whether the user can list every member's loans.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can list their own loans. The list is always
     * scoped to them, so any account that can sign in may.
     */
    public function viewOwn(User $user): bool
    {
        return $user->canLogIn();
    }

    /**
     * Determine whether the user can open a loan.
     */
    public function view(User $user, Loan $loan): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can lend books at the desk.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can take books back on a loan.
     */
    public function update(User $user, Loan $loan): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
