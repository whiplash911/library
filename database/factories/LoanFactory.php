<?php

namespace Database\Factories;

use App\Enums\CopyStatus;
use App\Models\BookCopy;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Loan>
 */
class LoanFactory extends Factory
{
    /**
     * Define the model's default state: an open loan due in a month, with no
     * copies yet. Use `withCopies()` to lend some.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'due_on' => Loan::defaultDueOn(),
        ];
    }

    /**
     * Lend that many new copies, or the given ones; they become circulating.
     *
     * @param  int|iterable<BookCopy>  $copies
     */
    public function withCopies(int|iterable $copies = 1): static
    {
        return $this->afterCreating(function (Loan $loan) use ($copies): void {
            $copies = is_int($copies)
                ? BookCopy::factory()->count($copies)->create(['status' => CopyStatus::Circulating])
                : collect($copies);

            foreach ($copies as $copy) {
                $copy->forceFill(['status' => CopyStatus::Circulating])->save();
                $loan->items()->create(['book_copy_id' => $copy->id]);
            }
        });
    }

    /**
     * The return date has passed with books still out.
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'due_on' => Loan::today()->subWeek(),
            'created_at' => now()->subMonths(2),
        ]);
    }

    /**
     * Every book came back.
     */
    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'returned_at' => now(),
        ]);
    }
}
