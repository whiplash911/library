<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

#[Signature('app:create-admin {--email= : The admin\'s email address} {--first-name=} {--last-name=} {--password= : Prompted for when omitted}')]
#[Description('Create a registered admin account (admins register everyone else)')]
class CreateAdmin extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $input = [
            'email' => Str::lower(trim((string) ($this->option('email') ?? $this->ask('Email')))),
            'first_name' => (string) ($this->option('first-name') ?? $this->ask('First name')),
            'last_name' => (string) ($this->option('last-name') ?? $this->ask('Last name')),
            'password' => (string) ($this->option('password') ?? $this->secret('Password')),
        ];

        $validator = Validator::make($input, [
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $admin = DB::transaction(function () use ($input): User {
            $admin = new User($input);
            $admin->forceFill([
                'email_verified_at' => now(),
                'registered_at' => now(),
            ])->save();

            $admin->assignRole(Role::findOrCreate(UserRole::Admin, UserRole::GUARD));

            return $admin;
        });

        $this->components->info("Admin {$admin->email} created.");

        return self::SUCCESS;
    }
}
