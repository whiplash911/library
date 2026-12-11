<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\IssueApiToken;
use App\Enums\ApiClient;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateApiTokenRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

class ApiTokenController extends Controller
{
    /**
     * Log in.
     *
     * Returns a bearer token for one client (`spa` or `mobile`). Send it as
     * `Authorization: Bearer <token>`. Only users who have completed
     * registration can log in.
     *
     * @unauthenticated
     *
     * @response 201 array{token: string}
     */
    public function store(CreateApiTokenRequest $request, IssueApiToken $issueApiToken): JsonResponse
    {
        $token = $issueApiToken->handle(
            $request->string('email')->value(),
            $request->string('password')->value(),
            $request->enum('client', ApiClient::class) ?? ApiClient::Spa,
        );

        return response()->json(['token' => $token], 201);
    }

    /**
     * Log out.
     *
     * Revokes the token used for this request. Tokens of the user's other clients stay valid.
     */
    public function destroy(Request $request): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->noContent();
    }
}
