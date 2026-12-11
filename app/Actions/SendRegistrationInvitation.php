<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\CompleteRegistrationNotification;
use Illuminate\Contracts\Auth\PasswordBrokerFactory;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Email a pending user a single-use link to complete their registration.
 * Any link sent earlier stops working, even when this email can't be sent.
 */
class SendRegistrationInvitation
{
    public function __construct(private PasswordBrokerFactory $brokers) {}

    /**
     * @return bool Whether the email was handed to the mail server. A failure
     *              is reported to the log, and staff can resend.
     *
     * @throws ValidationException when the user has already completed registration.
     */
    public function handle(User $user): bool
    {
        if ($user->isRegistered()) {
            throw ValidationException::withMessages([
                'user' => __('This user has already completed registration.'),
            ]);
        }

        $token = $this->brokers->broker('invitations')->createToken($user);

        try {
            $user->notify(new CompleteRegistrationNotification($token));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }

        return true;
    }
}
