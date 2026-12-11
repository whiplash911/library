<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\MemberSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class MemberSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeds_members_who_are_registered_pending_or_revoked(): void
    {
        $seeder = new MemberSeeder;
        $seeder->count = 300;
        $seeder->run();

        $this->assertSame(300, User::role(UserRole::Member)->count());
        $this->assertGreaterThan(0, User::query()->pending()->count());
        $this->assertGreaterThan(0, User::query()->revoked()->count());
        $this->assertGreaterThan(200, User::query()->active()->count());
        $this->assertSame(0, User::query()->pending()->whereNotNull('password')->count());
        $this->assertSame(0, User::query()->revoked()->whereColumn('revoked_at', '<', 'registered_at')->count());
        $this->assertGreaterThan(
            1,
            User::query()->registered()->selectRaw('distinct date(registered_at)')->get()->count(),
            'Registration dates should be spread out.',
        );
    }
}
