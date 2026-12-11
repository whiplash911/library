<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\SendRegistrationInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UserInvitationController extends Controller
{
    /**
     * Resend a registration invitation.
     *
     * Emails the pending user a new 24-hour link; any earlier link stops
     * working. Fails with 422 if the user has already completed registration.
     * Admins only.
     */
    public function store(User $user, SendRegistrationInvitation $sendInvitation): Response
    {
        Gate::authorize('resendInvitation', $user);

        $sendInvitation->handle($user);

        return response()->noContent(202);
    }
}
