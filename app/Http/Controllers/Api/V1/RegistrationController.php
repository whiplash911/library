<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CompleteRegistration;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteRegistrationRequest;
use App\Http\Resources\UserResource;

class RegistrationController extends Controller
{
    /**
     * Complete a registration.
     *
     * Uses the `token` and `email` from the invitation link to set the user's
     * name, password and optional phone. The link works once and expires 24
     * hours after it was sent. Afterwards the user can log in.
     *
     * @unauthenticated
     */
    public function store(CompleteRegistrationRequest $request, CompleteRegistration $completeRegistration): UserResource
    {
        /** @var array{token: string, email: string, first_name: string, last_name: string, password: string, phone?: string|null} $input */
        $input = $request->validated();

        return UserResource::make($completeRegistration->handle($input));
    }
}
