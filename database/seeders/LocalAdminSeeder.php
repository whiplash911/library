<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * A ready-to-use admin for local development only.
 *
 * Sign in at /administration/login with admin@e-library.test / password.
 * Never runs outside the local environment; create real admins with
 * `php artisan app:create-admin`.
 */
class LocalAdminSeeder extends Seeder
{
    public const string EMAIL = 'admin@e-library.test';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $admin = User::query()->firstOrNew(['email' => self::EMAIL]);
        $admin->fill([
            'first_name' => 'Ивана',
            'last_name' => 'Колева',
            'password' => 'password',
        ])->forceFill([
            'email_verified_at' => $admin->email_verified_at ?? now(),
            'registered_at' => $admin->registered_at ?? now(),
        ])->save();

        $admin->assignRole(Role::findOrCreate(UserRole::Admin, UserRole::GUARD));
    }
}
