<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Create a pending library account and send its registration invitation.
 *
 * The account is kept even when the email can't be sent: staff resend the
 * invitation from the user's profile (ADR 15).
 */
class RegisterUser
{
    public function __construct(private SendRegistrationInvitation $sendInvitation) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: string, card_number?: string|null}  $attributes
     */
    public function handle(array $attributes): RegistrationResult
    {
        $user = DB::transaction(function () use ($attributes): User {
            $user = User::create([
                'first_name' => $attributes['first_name'],
                'last_name' => $attributes['last_name'],
                'email' => $attributes['email'],
                'phone' => $attributes['phone'],
                'card_number' => $attributes['card_number'] ?? null,
            ]);

            $user->assignRole(Role::findOrCreate(UserRole::Member, UserRole::GUARD));

            return $user;
        });

        return new RegistrationResult($user, $this->sendInvitation->handle($user));
    }
}
