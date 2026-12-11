<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

/**
 * Create a pending library account and send its registration invitation.
 */
class RegisterUser
{
    public function __construct(private SendRegistrationInvitation $sendInvitation) {}

    /**
     * @param  array{email: string, card_number?: string|null}  $attributes
     */
    public function handle(array $attributes): User
    {
        $user = DB::transaction(function () use ($attributes): User {
            $user = User::create([
                'email' => $attributes['email'],
                'card_number' => $attributes['card_number'] ?? null,
            ]);

            $user->assignRole(Role::findOrCreate(UserRole::Member, UserRole::GUARD));

            return $user;
        });

        $this->sendInvitation->handle($user);

        return $user;
    }
}
