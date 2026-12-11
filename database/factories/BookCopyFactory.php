<?php

namespace Database\Factories;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookCopy>
 */
class BookCopyFactory extends Factory
{
    /**
     * Define the model's default state: a copy in circulation.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'book_id' => Book::factory(),
            'barcode' => fake()->unique()->numerify('TL##########'),
            'shelf_mark' => fake()->bothify('?-##'),
            'status' => CopyStatus::Circulating,
            'acquired_on' => fake()->dateTimeBetween('-10 years'),
        ];
    }

    public function status(CopyStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['status' => $status]);
    }
}
