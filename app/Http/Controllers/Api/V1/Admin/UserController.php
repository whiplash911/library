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
     * @status 201
     */
    public function store(RegisterUserRequest $request, RegisterUser $registerUser): JsonResponse
    {
        /** @var array{email: string, card_number?: string|null} $attributes */
        $attributes = $request->validated();

        return UserResource::make($registerUser->handle($attributes))
            ->response()
            ->setStatusCode(201);
    }
}
