<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SendRegistrationInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class UserInvitationController extends Controller
{
    /**
     * Email a pending user a new registration link; earlier links stop working.
     */
    public function store(User $user, SendRegistrationInvitation $sendInvitation): RedirectResponse
    {
        Gate::authorize('resendInvitation', $user);

        if ($sendInvitation->handle($user)) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('A new registration email was sent to :email.', ['email' => $user->email])]);
        } else {
            Inertia::flash('invitation_failed', true);
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The registration email couldn’t be sent.')]);
        }

        return back();
    }
}
