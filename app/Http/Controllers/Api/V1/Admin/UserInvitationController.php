<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\SendRegistrationInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class UserInvitationController extends Controller
{
    /**
     * Resend a registration invitation.
     *
     * Emails the pending user a new 24-hour link; any earlier link stops
     * working, even if this email can't be sent. Fails with 422 if the user
     * has already completed registration, and with 503 if the email can't be
     * sent right now. Admins only.
     *
     * @status 202
     */
    public function store(User $user, SendRegistrationInvitation $sendInvitation): Response|JsonResponse
    {
        Gate::authorize('resendInvitation', $user);

        if (! $sendInvitation->handle($user)) {
            return response()->json([
                'message' => __('The registration email couldn’t be sent. Try again later.'),
            ], 503);
        }

        return response()->noContent(202);
    }
}
