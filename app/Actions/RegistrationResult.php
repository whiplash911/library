<?php

namespace App\Actions;

use App\Models\User;

/**
 * The outcome of registering a user: the new pending account, and whether
 * its invitation email went out.
 */
final readonly class RegistrationResult
{
    public function __construct(
        public User $user,
        public bool $invitationSent,
    ) {}
}
