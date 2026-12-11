<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\CopyStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Cart;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartItemControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_adding_a_book_starts_a_cart_kept_for_24_hours(): void
    {
        $this->freezeSecond();
        $member = User::factory()->member()->create();
        $book = $this->lendableBook();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $book->id])
            ->assertOk()
            ->assertJsonPath('data.items.0.book.id', $book->id)
            ->assertJsonPath('data.items.0.added_at', now()->toIso8601String())
            ->assertJsonPath('data.expires_at', now()->addDay()->toIso8601String());

        $this->assertSame([$book->id], $member->cart()->firstOrFail()->books()->pluck('books.id')->all());
    }

    public function test_every_change_keeps_the_cart_for_another_24_hours(): void
    {
        $this->freezeSecond();
        $member = User::factory()->member()->create();
        Cart::factory()->for($member)->create(['expires_at' => now()->addHour()]);
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $this->lendableBook()->id])
            ->assertJsonPath('data.expires_at', now()->addDay()->toIso8601String());
    }

    public function test_adding_a_book_already_in_the_cart_keeps_it_once(): void
    {
        $member = User::factory()->member()->create();
        $book = $this->lendableBook();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $book->id])->assertOk();
        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $book->id])
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        $this->assertDatabaseCount('cart_items', 1);
    }

    public function test_books_from_an_expired_cart_do_not_come_back(): void
    {
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->expired()->create();
        $cart->books()->attach($this->lendableBook());
        $book = $this->lendableBook();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $book->id])
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.book.id', $book->id);
    }

    public function test_rejects_a_book_without_copies_to_lend_with_422_in_bulgarian(): void
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->status(CopyStatus::Lost)->create();
        Sanctum::actingAs(User::factory()->member()->create());

        $this->withHeader('Accept-Language', 'bg')
            ->postJson(route('api.v1.cart.items.store'), ['book_id' => $book->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id' => 'Тази книга не може да бъде запазена: библиотеката няма екземпляри за заемане.']);

        $this->assertDatabaseEmpty('carts');
    }

    public function test_rejects_a_book_the_member_has_already_reserved_with_422(): void
    {
        $member = User::factory()->member()->create();
        $book = $this->lendableBook();
        Reservation::factory()->for($member)->for($book)->ready()->create();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $book->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id' => 'You have already reserved this book.']);

        $this->assertDatabaseEmpty('carts');
    }

    public function test_rejects_a_book_past_the_limit_of_reservations_plus_cart_with_422(): void
    {
        config(['library.max_active_reservations' => 3]);
        $member = User::factory()->member()->create();
        Reservation::factory()->for($member)->count(2)->create();
        Reservation::factory()->for($member)->collected()->create();
        $cart = Cart::factory()->for($member)->create();
        $cart->books()->attach($this->lendableBook());
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $this->lendableBook()->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id' => 'You can hold at most 3 books at a time, including the books in your cart.']);

        $this->assertSame(1, $cart->books()->count());
    }

    public function test_rejects_a_missing_book_with_422_in_bulgarian(): void
    {
        Sanctum::actingAs(User::factory()->member()->create());

        $this->withHeader('Accept-Language', 'bg')
            ->postJson(route('api.v1.cart.items.store'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id' => 'Полето книга е задължително.']);
    }

    public function test_rejects_an_unknown_book_with_422(): void
    {
        Sanctum::actingAs(User::factory()->member()->create());

        $this->withHeader('Accept-Language', 'bg')
            ->postJson(route('api.v1.cart.items.store'), ['book_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['book_id' => 'Избраната стойност за книга е невалидна.']);
    }

    public function test_removing_a_book_keeps_the_others_and_extends_the_cart(): void
    {
        $this->freezeSecond();
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->create(['expires_at' => now()->addHour()]);
        $keep = $this->lendableBook();
        $remove = $this->lendableBook();
        $cart->books()->attach([$keep->id, $remove->id]);
        Sanctum::actingAs($member);

        $this->deleteJson(route('api.v1.cart.items.destroy', $remove))
            ->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.book.id', $keep->id)
            ->assertJsonPath('data.expires_at', now()->addDay()->toIso8601String());

        $this->assertSame([$keep->id], $cart->books()->pluck('books.id')->all());
    }

    public function test_removing_a_book_without_a_cart_returns_an_empty_cart(): void
    {
        Sanctum::actingAs(User::factory()->member()->create());

        $this->deleteJson(route('api.v1.cart.items.destroy', $this->lendableBook()))
            ->assertOk()
            ->assertJsonPath('data.items', [])
            ->assertJsonPath('data.expires_at', null);

        $this->assertDatabaseEmpty('carts');
    }

    public function test_forbids_staff_from_adding_books_with_403(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.cart.items.store'), ['book_id' => $this->lendableBook()->id])->assertForbidden();
    }

    private function lendableBook(): Book
    {
        $book = Book::factory()->create();
        BookCopy::factory()->for($book)->create();

        return $book;
    }
}
