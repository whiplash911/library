<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Enums\CopyStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Cart;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartCheckoutControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_reserves_every_book_in_the_cart_as_one_reservation_and_empties_it(): void
    {
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->create();
        $first = $this->lendableBook('Под игото');
        $second = $this->lendableBook('Тютюн');
        $cart->books()->attach($first);
        $cart->books()->attach($second);
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.checkout'))
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonCount(2, 'data.books')
            ->assertJsonPath('data.books.0.title', 'Под игото')
            ->assertJsonPath('data.books.1.title', 'Тютюн')
            ->assertJsonPath('data.pickup_by', null);

        $reservation = $member->reservations()->sole();
        $this->assertSame(ReservationStatus::Pending, $reservation->status);
        $this->assertSame([$first->id, $second->id], $reservation->books()->pluck('books.id')->all());
        $this->assertModelMissing($cart);
    }

    public function test_rejects_an_empty_cart_with_422(): void
    {
        Sanctum::actingAs(User::factory()->member()->create());

        $this->postJson(route('api.v1.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');
    }

    public function test_reserves_nothing_and_keeps_the_cart_with_422_if_any_book_fails(): void
    {
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->create();
        $fine = $this->lendableBook('Под игото');
        $lostItsCopies = $this->lendableBook('Тютюн');
        $alreadyReserved = $this->lendableBook('Бай Ганьо');
        $cart->books()->attach([$fine->id, $lostItsCopies->id, $alreadyReserved->id]);
        $lostItsCopies->copies()->update(['status' => CopyStatus::Lost]);
        Reservation::factory()->for($member)->withBooks($alreadyReserved)->create();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonCount(2, 'errors.cart');

        $this->assertSame(1, $member->reservations()->count());
        $this->assertSame(3, $cart->books()->count());
    }

    public function test_rejects_with_422_when_the_limit_was_reached_since_adding(): void
    {
        config(['library.max_active_reservations' => 2]);
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->create();
        $cart->books()->attach([$this->lendableBook('Под игото')->id, $this->lendableBook('Тютюн')->id]);
        Reservation::factory()->for($member)->withBooks(1)->create();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonCount(1, 'errors.cart');

        $this->assertSame(1, $member->reservations()->count());
        $this->assertSame(2, $cart->books()->count());
    }

    public function test_rejects_an_expired_cart_as_empty_with_422(): void
    {
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->expired()->create();
        $cart->books()->attach($this->lendableBook('Под игото'));
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('cart');

        $this->assertSame(0, Reservation::query()->count());
    }

    public function test_forbids_staff_from_checking_out_with_403(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.cart.checkout'))->assertForbidden();
    }

    private function lendableBook(string $title): Book
    {
        $book = Book::factory()->create(['title' => $title]);
        BookCopy::factory()->for($book)->create();

        return $book;
    }
}
