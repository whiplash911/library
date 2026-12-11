<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\CompleteRegistrationNotification;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Validation\ValidationException;

/**
 * Email a pending user a single-use link to complete their registration.
 * Any link sent earlier stops working.
 */
class SendRegistrationInvitation
{
    public function __construct(private PasswordBrokerFactory $brokers) {}

    /**
     * @throws ValidationException when the user has already completed registration.
     */
    public function handle(User $user): void
    {
        if ($user->isRegistered()) {
            throw ValidationException::withMessages([
                'user' => __('This user has already completed registration.'),
            ]);
        }

        $token = $this->brokers->broker('invitations')->createToken($user);

        $user->notify(new CompleteRegistrationNotification($token));
    }
}
