<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Dummy library members for local development.
 *
 * About 1,000 members with the `member` role: most registered over the past
 * six years, some pending (invited, registration not completed) and some
 * revoked. Registered members can log in with the password `password`.
 * Run it on a fresh database: `php artisan migrate:fresh --seed`.
 */
class MemberSeeder extends Seeder
{
    /** How many members to create. */
    public int $count = 1000;

    /** Share of members who were invited but have not completed registration. */
    private const float PENDING_SHARE = 0.08;

    /** Share of registered members whose account has been revoked. */
    private const float REVOKED_SHARE = 0.06;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('password');
        $firstCardNumber = (int) User::query()->max('id') + 1;
        $rows = [];

        for ($index = 0; $index < $this->count; $index++) {
            $rows[] = fake()->boolean((int) (self::PENDING_SHARE * 100))
                ? $this->pendingMember($index)
                : $this->registeredMember($index, $password);
            $rows[$index]['card_number'] = fake()->boolean(85)
                ? sprintf('TL-%06d', $firstCardNumber + $index)
                : null;
        }

        $memberRole = Role::findOrCreate(UserRole::Member, UserRole::GUARD);

        foreach (array_chunk($rows, 250) as $chunk) {
            $emails = array_column($chunk, 'email');
            User::query()->insert($chunk);

            $roleAssignments = User::query()
                ->whereIn('email', $emails)
                ->pluck('id')
                ->map(fn (int $id): array => [
                    'role_id' => $memberRole->id,
                    'model_type' => (new User)->getMorphClass(),
                    'model_id' => $id,
                ])
                ->all();

            DB::table(config('permission.table_names.model_has_roles'))->insert($roleAssignments);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * An account an admin created recently; the invitation hasn't been used yet.
     *
     * @return array<string, mixed>
     */
    private function pendingMember(int $index): array
    {
        [$firstName, $lastName] = BulgarianNames::random();
        $invitedAt = CarbonImmutable::instance(fake()->dateTimeBetween('-30 days'));

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $this->email($firstName, $lastName, $index),
            'phone' => $this->phone(),
            'email_verified_at' => null,
            'password' => null,
            'registered_at' => null,
            'revoked_at' => null,
            'remember_token' => null,
            'created_at' => $invitedAt,
            'updated_at' => $invitedAt,
        ];
    }

    /**
     * A member who completed registration at a random time in the past six
     * years, a few days after being invited, and who may since have been revoked.
     *
     * @return array<string, mixed>
     */
    private function registeredMember(int $index, string $password): array
    {
        [$firstName, $lastName] = BulgarianNames::random();
        $registeredAt = CarbonImmutable::instance(fake()->dateTimeBetween('-6 years'));
        $invitedAt = $registeredAt->subMinutes(fake()->numberBetween(5, 60 * 23));
        $revokedAt = fake()->boolean((int) (self::REVOKED_SHARE * 100))
            ? CarbonImmutable::instance(fake()->dateTimeBetween($registeredAt))
            : null;

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $this->email($firstName, $lastName, $index),
            'phone' => fake()->boolean(60) ? $this->phone() : null,
            'email_verified_at' => $registeredAt,
            'password' => $password,
            'registered_at' => $registeredAt,
            'revoked_at' => $revokedAt,
            'remember_token' => Str::random(10),
            'created_at' => $invitedAt,
            'updated_at' => $revokedAt ?? $registeredAt,
        ];
    }

    /**
     * A Bulgarian mobile number in international format, e.g. +359881234567.
     */
    private function phone(): string
    {
        return '+3598'.fake()->randomElement(['7', '8', '9']).fake()->numerify('#######');
    }

    /**
     * A unique address on a reserved example domain, e.g. maria.ivanova.42@example.org.
     */
    private function email(string $firstName, string $lastName, int $index): string
    {
        return Str::slug("$firstName $lastName", '.').".{$index}@".fake()->randomElement(['example.org', 'example.com', 'example.net']);
    }
}
