<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Validation\ValidationException;

/**
 * Finish a pending registration from the invitation link: set the user's
 * name, password and optional phone, and allow them to log in.
 */
class CompleteRegistration
{
    public function __construct(private PasswordBrokerFactory $brokers) {}

    /**
     * @param  array{token: string, email: string, first_name: string, last_name: string, password: string, phone?: string|null}  $input
     *
     * @throws ValidationException when the link is invalid, expired, already used or the account is registered.
     */
    public function handle(#[\SensitiveParameter] array $input): User
    {
        $registeredUser = null;

        $status = $this->brokers->broker('invitations')->reset(
            [
                'email' => $input['email'],
                'token' => $input['token'],
                'password' => $input['password'],
            ],
            function (User $user, string $password) use ($input, &$registeredUser): void {
                if ($user->isRegistered()) {
                    return;
                }

                $user->forceFill([
                    'first_name' => $input['first_name'],
                    'last_name' => $input['last_name'],
                    'phone' => $input['phone'] ?? null,
                    'password' => $password,
                    'email_verified_at' => now(),
                    'registered_at' => now(),
                ])->save();

                $registeredUser = $user;
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET || $registeredUser === null) {
            throw ValidationException::withMessages([
                'token' => __('This registration link is invalid or has expired. Ask the library to send you a new one.'),
            ]);
        }

        return $registeredUser;
    }
}
