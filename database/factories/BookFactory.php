<?php

namespace Database\Factories;

use App\Enums\BookFormat;
use App\Models\Book;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Book>
 */
class BookFactory extends Factory
{
    /** Number of dummy covers in `public/images/covers`. */
    public const int COVER_COUNT = 12;

    /**
     * Define the model's default state: a printed book in Bulgarian.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => rtrim(fake()->sentence(3), '.'),
            'isbn' => fake()->unique()->isbn13(),
            'language' => 'bg',
            'format' => BookFormat::Print,
            'publisher' => fake()->company(),
            'published_year' => fake()->numberBetween(1950, (int) now()->year),
            'pages' => fake()->numberBetween(80, 900),
            'description' => fake()->paragraph(),
            'cover_image' => self::dummyCover(fake()->numberBetween(1, self::COVER_COUNT)),
        ];
    }

    /**
     * Path of a dummy cover image, relative to `public/`.
     */
    public static function dummyCover(int $number): string
    {
        return sprintf('images/covers/cover-%02d.svg', $number);
    }

    public function inEnglish(): static
    {
        return $this->state(fn (array $attributes): array => ['language' => 'en']);
    }

    public function largePrint(): static
    {
        return $this->state(fn (array $attributes): array => ['format' => BookFormat::LargePrint]);
    }

    public function audiobook(): static
    {
        return $this->state(fn (array $attributes): array => ['format' => BookFormat::Audiobook, 'pages' => null]);
    }
}
