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
     * Define the model's default state: a reservation waiting for staff, with no books yet.
     * Use `withBooks()` to add some.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => ReservationStatus::Pending,
        ];
    }

    /**
     * Reserve the given books, or that many new ones.
     *
     * @param  int|iterable<Book>|Book  $books
     */
    public function withBooks(int|iterable|Book $books = 1): static
    {
        return $this->afterCreating(function (Reservation $reservation) use ($books): void {
            $reservation->books()->attach(match (true) {
                is_int($books) => Book::factory()->count($books)->create(),
                $books instanceof Book => [$books->id],
                default => collect($books)->map(fn (Book $book): int => $book->id)->all(),
            });
        });
    }

    /**
     * The books are waiting at the front desk.
     */
    public function ready(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Ready,
            'ready_at' => now(),
            'pickup_by' => now()->addDays(3),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ReservationStatus::Completed,
            'ready_at' => now()->subDays(2),
            'pickup_by' => now()->addDay(),
            'completed_at' => now(),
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
