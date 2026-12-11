<?php

namespace App\Actions;

use App\Enums\ApiClient;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Log a registered user in for one API client and return a token named after it.
 */
class IssueApiToken
{
    /**
     * @throws ValidationException when the credentials are wrong or the account is still pending.
     */
    public function handle(string $email, #[\SensitiveParameter] string $password, ApiClient $client): string
    {
        $user = User::query()->active()->where('email', $email)->first();

        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        return $user->createToken($client->value)->plainTextToken;
    }
}
