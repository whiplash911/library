<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Actions\RegisterUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RegisterUserRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    /**
     * Register a library user.
     *
     * Creates a pending account and emails the user a link to complete their
     * registration. The link is valid for 24 hours. The user cannot log in
     * until they complete it. Admins only.
     *
     * If the email can't be sent, the account is still created and
     * `meta.invitation_sent` is `false`: resend the invitation later.
     *
     * @status 201
     */
    public function store(RegisterUserRequest $request, RegisterUser $registerUser): JsonResponse
    {
        /** @var array{first_name: string, last_name: string, email: string, phone: string, card_number?: string|null} $attributes */
        $attributes = $request->validated();
        $result = $registerUser->handle($attributes);

        return UserResource::make($result->user)
            ->additional(['meta' => [
                /** Whether the registration email was sent. */
                'invitation_sent' => $result->invitationSent,
            ]])
            ->response()
            ->setStatusCode(201);
    }
}
