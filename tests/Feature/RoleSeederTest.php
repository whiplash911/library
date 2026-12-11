<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class RoleSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeded_roles_can_be_assigned_to_users(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(RoleSeeder::class);

        $admin = User::factory()->create()->assignRole('admin');
        $member = User::factory()->create()->assignRole('member');

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertFalse($member->hasRole('admin'));
        $this->assertTrue($member->hasRole('member'));
    }
}
