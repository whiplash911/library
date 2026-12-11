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

    public function test_circulating_copies_exclude_lost_withdrawn_and_in_repair_copies(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->count(2)->create();
        BookCopy::factory()->for($book)->status(CopyStatus::Lost)->create();
        BookCopy::factory()->for($book)->status(CopyStatus::InRepair)->create();

        $this->assertSame(2, $book->circulatingCopies()->count());
        $this->assertSame(4, $book->copies()->count());
    }

    public function test_cover_url_points_at_the_public_image(): void
    {
        $book = Book::factory()->make(['cover_image' => 'images/covers/cover-01.svg']);

        $this->assertSame(asset('images/covers/cover-01.svg'), $book->cover_url);
    }
}
