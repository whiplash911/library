<?php

namespace Tests\Feature\Http\Controllers\Api\V1\Admin;

use App\Models\User;
use App\Notifications\CompleteRegistrationNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_when_no_token_is_provided(): void
    {
        $this->postJson(route('api.v1.admin.users.store'), ['email' => 'reader@example.com'])
            ->assertUnauthorized();
    }

    public function test_forbids_members_from_registering_users_with_403(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson(route('api.v1.admin.users.store'), ['email' => 'reader@example.com'])
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'reader@example.com']);
    }

    public function test_admin_creates_a_pending_member_and_emails_the_invitation(): void
    {
        Notification::fake();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.admin.users.store'), [
            'email' => 'Reader@Example.com',
            'card_number' => 'LIB-0001',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'reader@example.com')
            ->assertJsonPath('data.card_number', 'LIB-0001')
            ->assertJsonPath('data.is_registered', false)
            ->assertJsonPath('data.roles', ['member']);

        $user = User::query()->where('email', 'reader@example.com')->sole();
        $this->assertNull($user->password);
        $this->assertNull($user->registered_at);
        Notification::assertSentTo($user, CompleteRegistrationNotification::class);
    }

    public function test_card_number_may_be_left_blank(): void
    {
        Notification::fake();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.admin.users.store'), ['email' => 'one@example.com', 'card_number' => ''])
            ->assertCreated()
            ->assertJsonPath('data.card_number', null);

        $this->postJson(route('api.v1.admin.users.store'), ['email' => 'two@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.card_number', null);
    }

    public function test_rejects_an_email_or_card_number_that_is_already_taken_with_422(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        User::factory()->create(['email' => 'taken@example.com', 'card_number' => 'LIB-0001']);

        $this->postJson(route('api.v1.admin.users.store'), [
            'email' => 'TAKEN@example.com',
            'card_number' => 'LIB-0001',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email' => 'The email has already been taken.',
                'card_number' => 'The card number has already been taken.',
            ]);
    }

    public function test_rejects_a_missing_email_with_422(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.admin.users.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => 'The email field is required.']);
    }
}
