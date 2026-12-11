<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state: a registered user.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'card_number' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'registered_at' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the user was created by an admin but has not completed registration.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'first_name' => null,
            'last_name' => null,
            'email_verified_at' => null,
            'password' => null,
            'registered_at' => null,
            'remember_token' => null,
        ]);
    }

    /**
     * Indicate that the library has revoked the account.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'revoked_at' => now(),
        ]);
    }

    /**
     * Indicate that the user has the member role (a library patron).
     */
    public function member(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->assignRole(Role::findOrCreate(UserRole::Member, UserRole::GUARD));
        });
    }

    /**
     * Indicate that the user has the admin role.
     */
    public function admin(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->assignRole(Role::findOrCreate(UserRole::Admin, UserRole::GUARD));
        });
    }
}
