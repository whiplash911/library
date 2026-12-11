<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can register new library users.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can resend a registration invitation.
     */
    public function resendInvitation(User $user, User $invitee): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
