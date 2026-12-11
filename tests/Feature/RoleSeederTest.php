<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeds_one_role_per_case_and_running_it_twice_adds_nothing(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $this->assertSame(count(UserRole::cases()), Role::query()->count());

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create()->assignRole($role);

            $this->assertTrue($user->hasRole($role));
        }
    }
}
