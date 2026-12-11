<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReservationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lists_only_the_members_own_reservations_newest_first(): void
    {
        $member = User::factory()->member()->create();
        $old = Reservation::factory()->for($member)->completed()->withBooks(1)->create(['created_at' => now()->subMonth()]);
        $new = Reservation::factory()->for($member)->ready()->withBooks(2)->create();
        Reservation::factory()->withBooks(1)->create();
        Sanctum::actingAs($member);

        $this->getJson(route('api.v1.reservations.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.0.status', 'ready')
            ->assertJsonCount(2, 'data.0.books')
            ->assertJsonPath('data.0.books.0.id', $new->books()->first()?->id)
            ->assertJsonPath('data.0.pickup_by', $new->pickup_by?->toIso8601String())
            ->assertJsonPath('data.1.id', $old->id)
            ->assertJsonPath('meta.total', 2);
    }

    public function test_cancelling_keeps_the_reservation_as_cancelled(): void
    {
        $this->freezeSecond();
        $member = User::factory()->member()->create();
        $reservation = Reservation::factory()->for($member)->ready()->create();
        Sanctum::actingAs($member);

        $this->deleteJson(route('api.v1.reservations.destroy', $reservation))
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.cancelled_at', now()->toIso8601String());

        $this->assertSame(ReservationStatus::Cancelled, $reservation->refresh()->status);
    }

    public function test_rejects_cancelling_a_completed_reservation_with_422(): void
    {
        $member = User::factory()->member()->create();
        $reservation = Reservation::factory()->for($member)->completed()->create();
        Sanctum::actingAs($member);

        $this->deleteJson(route('api.v1.reservations.destroy', $reservation))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reservation');

        $this->assertSame(ReservationStatus::Completed, $reservation->refresh()->status);
    }

    public function test_returns_404_for_another_members_reservation(): void
    {
        $reservation = Reservation::factory()->create();
        Sanctum::actingAs(User::factory()->member()->create());

        $this->deleteJson(route('api.v1.reservations.destroy', $reservation))->assertNotFound();

        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
    }
}
