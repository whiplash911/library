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

    public function test_reserves_every_book_in_the_cart_and_empties_it(): void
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
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'pending')
            ->assertJsonPath('data.0.book.title', 'Под игото')
            ->assertJsonPath('data.1.book.title', 'Тютюн')
            ->assertJsonPath('data.0.pickup_by', null);

        $this->assertSame(
            [$first->id, $second->id],
            $member->reservations()->where('status', ReservationStatus::Pending)->orderBy('id')->pluck('book_id')->all(),
        );
        $this->assertModelMissing($cart);
    }

    public function test_rejects_an_empty_cart_with_422(): void
    {
        Sanctum::actingAs(User::factory()->member()->create());

        $this->withHeader('Accept-Language', 'bg')
            ->postJson(route('api.v1.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cart' => 'Количката ви е празна.']);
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
        Reservation::factory()->for($member)->for($alreadyReserved)->create();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.cart', [
                'Тютюн can no longer be reserved: the library has no copies to lend.',
                'You have already reserved Бай Ганьо.',
            ]);

        $this->assertSame(1, $member->reservations()->count());
        $this->assertSame(3, $cart->books()->count());
    }

    public function test_rejects_with_422_when_the_limit_was_reached_since_adding(): void
    {
        config(['library.max_active_reservations' => 2]);
        $member = User::factory()->member()->create();
        $cart = Cart::factory()->for($member)->create();
        $cart->books()->attach([$this->lendableBook('Под игото')->id, $this->lendableBook('Тютюн')->id]);
        Reservation::factory()->for($member)->create();
        Sanctum::actingAs($member);

        $this->postJson(route('api.v1.cart.checkout'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.cart', ['You can hold at most 2 books at a time, including the books in your cart.']);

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
            ->assertJsonValidationErrors(['cart' => 'Your cart is empty.']);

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
