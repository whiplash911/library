<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\CopyStatus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Genre;
use App\Models\User;
use Database\Seeders\GenreSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CatalogueControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(GenreSeeder::class);
    }

    public function test_guests_see_the_newest_books_first_with_bulgarian_filter_labels(): void
    {
        $older = $this->book('Под игото', 'Иван Вазов', addedDaysAgo: 3, copies: 2);
        $newest = $this->book('Middlemarch', 'George Eliot', addedDaysAgo: 0, copies: 1, language: 'en');

        $this->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('catalogue/index')
                ->where('total', 2)
                ->has('books.data', 2)
                ->where('books.data.0', [
                    'id' => $newest->id,
                    'title' => 'Middlemarch',
                    'author' => 'George Eliot',
                    'genre' => 'fiction',
                    'format' => 'print',
                    'language' => 'en',
                    'cover_url' => asset((string) $newest->cover_image),
                    'added_at' => $newest->created_at?->toIso8601String(),
                    'copies_available' => 1,
                ])
                ->where('books.data.1.id', $older->id)
                ->where('books.data.1.copies_available', 2)
                ->where('filters', [
                    'q' => '',
                    'genre' => null,
                    'format' => null,
                    'language' => null,
                    'added' => null,
                    'available' => false,
                    'sort' => 'newest',
                ])
                ->where('options.genres.0', ['value' => 'fiction', 'label' => 'Художествена литература'])
                ->where('auth.user', null));
    }

    public function test_shows_24_books_a_page_and_loads_the_next_page_on_request(): void
    {
        Book::factory()->count(30)->create();

        $this->get(route('home'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('total', 30)
                ->has('books.data', 24));

        $this->get(route('home', ['page' => 2]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('total', 30)
                ->has('books.data', 6));
    }

    public function test_filters_by_genre(): void
    {
        $this->book('Под игото', 'Иван Вазов', genres: ['fiction', 'bulgarian-authors']);
        $this->book('Middlemarch', 'George Eliot');

        $this->get(route('home', ['genre' => 'bulgarian-authors']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('filters.genre', 'bulgarian-authors')
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Под игото'));
    }

    public function test_searches_titles_and_authors(): void
    {
        $this->book('Под игото', 'Иван Вазов');
        $this->book('The Time Machine', 'H. G. Wells');

        $this->get(route('home', ['q' => '  Вазов ']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('filters.q', 'Вазов')
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Под игото'));

        $this->get(route('home', ['q' => 'time MACHINE']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('books.data', 1)
                ->where('books.data.0.title', 'The Time Machine'));

        $this->get(route('home', ['q' => '100%']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 0));
    }

    public function test_on_the_shelf_filter_hides_books_without_circulating_copies(): void
    {
        $this->book('Под игото', 'Иван Вазов', copies: 1);
        $lost = $this->book('Middlemarch', 'George Eliot', copies: 0);
        BookCopy::factory()->for($lost)->status(CopyStatus::Lost)->create();

        $this->get(route('home', ['available' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('books.data', 1)
                ->where('books.data.0.title', 'Под игото')
                ->where('books.data.0.copies_available', 1));
    }

    public function test_filters_by_format_language_and_date_added(): void
    {
        $this->book('Под игото', 'Иван Вазов', addedDaysAgo: 40);
        $this->book('Middlemarch', 'George Eliot', addedDaysAgo: 2, language: 'en');
        Book::factory()->audiobook()->create(['title' => 'Бай Ганьо']);

        $this->get(route('home', ['language' => 'en']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('books.data', 1)->where('books.data.0.title', 'Middlemarch'));

        $this->get(route('home', ['format' => 'audiobook']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('books.data', 1)->where('books.data.0.title', 'Бай Ганьо'));

        $this->get(route('home', ['added' => 'month']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 2));
    }

    public function test_sorts_by_title_and_by_first_author(): void
    {
        $this->book('Middlemarch', 'George Eliot');
        $this->book('Alice in Wonderland', 'Lewis Carroll');
        $this->book('The Histories', 'Herodotus');

        $this->get(route('home', ['sort' => 'title']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('books.data', fn ($books): bool => collect($books)->pluck('title')->all() === [
                    'Alice in Wonderland',
                    'Middlemarch',
                    'The Histories',
                ]));

        $this->get(route('home', ['sort' => 'author']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('books.data', fn ($books): bool => collect($books)->pluck('author')->all() === [
                    'George Eliot',
                    'Herodotus',
                    'Lewis Carroll',
                ]));
    }

    public function test_ignores_unknown_filter_values(): void
    {
        $this->book('Под игото', 'Иван Вазов');

        $this->get(route('home', ['genre' => 'cookbooks', 'sort' => 'random', 'format' => 'scroll']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('filters.genre', null)
                ->where('filters.format', null)
                ->where('filters.sort', 'newest')
                ->has('books.data', 1));
    }

    public function test_shares_the_logged_in_user_for_the_profile_menu(): void
    {
        $user = User::factory()->create(['first_name' => 'Мария', 'last_name' => 'Петрова']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('auth.user', [
                    'id' => $user->id,
                    'first_name' => 'Мария',
                    'last_name' => 'Петрова',
                    'full_name' => 'Мария Петрова',
                ]));
    }

    /**
     * A printed book by one author with circulating copies.
     *
     * @param  list<string>  $genres
     */
    private function book(string $title, string $author, int $addedDaysAgo = 1, int $copies = 1, string $language = 'bg', array $genres = ['fiction']): Book
    {
        $book = Book::factory()->create([
            'title' => $title,
            'language' => $language,
            'created_at' => now()->subDays($addedDaysAgo),
        ]);
        $book->authors()->attach(Author::factory()->create(['name' => $author]), ['position' => 0]);
        $book->genres()->attach(Genre::query()->whereIn('slug', $genres)->pluck('id'));
        BookCopy::factory()->for($book)->count($copies)->create();

        return $book;
    }
}
