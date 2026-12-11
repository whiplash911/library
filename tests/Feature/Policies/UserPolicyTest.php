<?php

namespace Tests\Feature\Policies;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UserPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_admins_can_register_users_and_resend_invitations(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $pending = User::factory()->pending()->create();

        $this->assertTrue($admin->can('create', User::class));
        $this->assertTrue($admin->can('resendInvitation', $pending));
        $this->assertFalse($member->can('create', User::class));
        $this->assertFalse($member->can('resendInvitation', $pending));
    }
}
