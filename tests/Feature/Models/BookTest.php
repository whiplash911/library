<?php

namespace Tests\Feature\Models;

use App\Enums\CopyStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class BookTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_lists_authors_in_credit_order(): void
    {
        $book = Book::factory()->create();
        $second = Author::factory()->create(['name' => 'Второ Име']);
        $first = Author::factory()->create(['name' => 'Първо Име']);
        $book->authors()->attach([$second->id => ['position' => 1], $first->id => ['position' => 0]]);

        $this->assertSame(['Първо Име', 'Второ Име'], $book->authors()->pluck('name')->all());
    }

    public function test_available_copies_are_free_and_counted_copies_leave_out_lost_ones(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->count(2)->create();
        BookCopy::factory()->for($book)->status(CopyStatus::Circulating)->create();
        BookCopy::factory()->for($book)->status(CopyStatus::Lost)->create();

        $this->assertSame(2, $book->availableCopies()->count());
        $this->assertSame(3, $book->countedCopies()->count());
        $this->assertSame(4, $book->copies()->count());
    }

    public function test_cover_url_points_at_the_public_image(): void
    {
        $book = Book::factory()->make(['cover_image' => 'images/covers/cover-01.svg']);

        $this->assertSame(asset('images/covers/cover-01.svg'), $book->cover_url);
    }
}
