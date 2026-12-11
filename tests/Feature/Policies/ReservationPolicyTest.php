<?php

namespace Tests\Feature\Policies;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ReservationPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_only_registered_members_whose_account_is_not_revoked_can_reserve(): void
    {
        $member = User::factory()->member()->create();
        $pendingMember = User::factory()->member()->pending()->create();
        $revokedMember = User::factory()->member()->revoked()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue($member->can('create', Reservation::class));
        $this->assertFalse($pendingMember->can('create', Reservation::class));
        $this->assertFalse($revokedMember->can('create', Reservation::class));
        $this->assertFalse($admin->can('create', Reservation::class));
    }

    public function test_members_cancel_only_their_own_reservations_and_others_are_not_found(): void
    {
        $member = User::factory()->member()->create();
        $own = Reservation::factory()->for($member)->create();
        $someoneElses = Reservation::factory()->create();

        $this->assertTrue(Gate::forUser($member)->allows('cancel', $own));
        $this->assertSame(404, Gate::forUser($member)->inspect('cancel', $someoneElses)->status());
    }
}
