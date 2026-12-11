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
        $old = Reservation::factory()->for($member)->collected()->create(['created_at' => now()->subMonth()]);
        $new = Reservation::factory()->for($member)->ready()->create();
        Reservation::factory()->create();
        Sanctum::actingAs($member);

        $this->getJson(route('api.v1.reservations.index'))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.0.status', 'ready')
            ->assertJsonPath('data.0.book.id', $new->book_id)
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

    public function test_rejects_cancelling_a_collected_reservation_with_422(): void
    {
        $member = User::factory()->member()->create();
        $reservation = Reservation::factory()->for($member)->collected()->create();
        Sanctum::actingAs($member);

        $this->withHeader('Accept-Language', 'bg')
            ->deleteJson(route('api.v1.reservations.destroy', $reservation))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['reservation' => 'Тази резервация вече не може да бъде отменена.']);

        $this->assertSame(ReservationStatus::Collected, $reservation->refresh()->status);
    }

    public function test_returns_404_for_another_members_reservation(): void
    {
        $reservation = Reservation::factory()->create();
        Sanctum::actingAs(User::factory()->member()->create());

        $this->deleteJson(route('api.v1.reservations.destroy', $reservation))->assertNotFound();

        $this->assertSame(ReservationStatus::Pending, $reservation->refresh()->status);
    }
}
