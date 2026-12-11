<?php

namespace Tests\Feature\Database\Seeders;

use App\Enums\BookFormat;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use Database\Seeders\BookSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BookSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeds_the_requested_number_of_books_with_authors_genres_copies_and_covers(): void
    {
        $seeder = new BookSeeder;
        $seeder->count = 400;
        $seeder->run();

        $this->assertSame(400, Book::query()->count());
        $this->assertSame(0, Book::query()->doesntHave('authors')->count());
        $this->assertSame(0, Book::query()->doesntHave('genres')->count());
        $this->assertSame(0, Book::query()->doesntHave('copies')->count());
        $this->assertSame(0, Book::query()->whereNull('cover_image')->count());
        $this->assertFileExists(public_path((string) Book::query()->value('cover_image')));
        $this->assertTrue(Book::query()->where('language', 'en')->exists());
        $this->assertTrue(Book::query()->where('format', BookFormat::Audiobook)->exists());
    }

    public function test_best_sellers_have_several_copies_and_bulgarian_classics_are_tagged(): void
    {
        $seeder = new BookSeeder;
        $seeder->count = 0;
        $seeder->run();

        $underTheYoke = Book::query()
            ->where('title', 'Под игото')
            ->where('format', BookFormat::Print)
            ->withCount('copies')
            ->orderByDesc('copies_count')
            ->firstOrFail();

        $this->assertGreaterThanOrEqual(5, $underTheYoke->copies_count);
        $this->assertSame('Иван Вазов', $underTheYoke->authors->first()?->name);
        $this->assertEqualsCanonicalizing(['fiction', 'bulgarian-authors'], $underTheYoke->genres->pluck('slug')->all());
        $this->assertSame(1, Author::query()->where('name', 'Иван Вазов')->count());
        $this->assertSame(BookCopy::query()->count(), BookCopy::query()->distinct()->count('barcode'));
    }
}
