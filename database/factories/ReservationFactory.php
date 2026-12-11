<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    /**
     * Define the model's default state: a reservation waiting for staff.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'book_id' => Book::factory(),
            'status' => ReservationStatus::Pending,
        ];
    }

    /**
     * A copy is waiting at the front desk.
     */
    public function ready(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Ready,
            'ready_at' => now(),
            'pickup_by' => now()->addDays(3),
        ]);
    }

    public function collected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Collected,
            'ready_at' => now()->subDays(2),
            'pickup_by' => now()->addDay(),
            'collected_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Cancelled,
            'cancelled_at' => now(),
        ]);
    }
}
