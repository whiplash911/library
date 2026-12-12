<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_an_empty_cart_to_a_member_without_one(): void
    {
        Sanctum::actingAs(User::factory()->member()->create());

        $this->getJson(route('api.v1.cart.show'))
            ->assertOk()
            ->assertExactJson(['data' => [
                'items' => [],
                'expires_at' => null,
                'limits' => ['max_books_per_reservation' => 5, 'max_open_reservations' => 5, 'open_reservations' => 0, 'remaining_books' => 5],
            ]]);
    }

    public function test_shows_the_books_in_the_order_they_were_added(): void
    {
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->create();
        $first = $this->lendableBook('Под игото');
        $second = $this->lendableBook('Тютюн');
        $cart->books()->attach($first);
        $cart->books()->attach($second);
        Sanctum::actingAs($member);

        $this->getJson(route('api.v1.cart.show'))
            ->assertOk()
            ->assertJsonPath('data.items.0.book.title', 'Под игото')
            ->assertJsonPath('data.items.0.book.copies_available', 1)
            ->assertJsonPath('data.items.1.book.title', 'Тютюн')
            ->assertJsonPath('data.expires_at', $cart->expires_at->toIso8601String())
            ->assertJsonPath('data.limits.remaining_books', 3);
    }

    public function test_returns_an_empty_cart_and_deletes_the_old_one_once_expired(): void
    {
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->expired()->create();
        $cart->books()->attach($this->lendableBook('Под игото'));
        Sanctum::actingAs($member);

        $this->getJson(route('api.v1.cart.show'))
            ->assertOk()
            ->assertJsonPath('data.items', []);

        $this->assertModelMissing($cart);
    }

    public function test_emptying_deletes_the_cart_and_its_books_and_returns_204(): void
    {
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->create();
        $cart->books()->attach($this->lendableBook('Под игото'));
        Sanctum::actingAs($member);

        $this->deleteJson(route('api.v1.cart.destroy'))->assertNoContent();

        $this->assertModelMissing($cart);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_forbids_staff_from_using_a_cart_with_403(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson(route('api.v1.cart.show'))->assertForbidden();
    }

    public function test_returns_401_when_no_token_is_provided(): void
    {
        $this->getJson(route('api.v1.cart.show'))->assertUnauthorized();
    }

    public function test_model_prune_deletes_expired_carts_only(): void
    {
        $expired = Cart::factory()->expired()->create();
        $current = Cart::factory()->create();

        $this->artisan('model:prune', ['--model' => [Cart::class]])->assertSuccessful();

        $this->assertModelMissing($expired);
        $this->assertModelExists($current);
    }

    private function lendableBook(string $title): Book
    {
        $book = Book::factory()->create(['title' => $title]);
        BookCopy::factory()->for($book)->create();

        return $book;
    }
}
