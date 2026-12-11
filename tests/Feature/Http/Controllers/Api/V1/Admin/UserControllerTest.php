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

    private const array DETAILS = ['first_name' => 'Мария', 'last_name' => 'Петрова', 'phone' => '+359881234567'];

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
            'first_name' => 'Мария',
            'last_name' => 'Петрова',
            'email' => 'Reader@Example.com',
            'phone' => '+359 88 123 4567',
            'card_number' => 'LIB-0001',
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'reader@example.com')
            ->assertJsonPath('data.card_number', 'LIB-0001')
            ->assertJsonPath('data.is_registered', false)
            ->assertJsonPath('data.roles', ['member'])
            ->assertJsonPath('data.phone', '+359881234567')
            ->assertJsonPath('meta.invitation_sent', true);

        $user = User::query()->where('email', 'reader@example.com')->sole();
        $this->assertNull($user->password);
        $this->assertNull($user->registered_at);
        Notification::assertSentTo($user, CompleteRegistrationNotification::class);
    }

    public function test_card_number_may_be_left_blank(): void
    {
        Notification::fake();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.admin.users.store'), [...self::DETAILS, 'email' => 'one@example.com', 'card_number' => ''])
            ->assertCreated()
            ->assertJsonPath('data.card_number', null);

        $this->postJson(route('api.v1.admin.users.store'), [...self::DETAILS, 'email' => 'two@example.com'])
            ->assertCreated()
            ->assertJsonPath('data.card_number', null);
    }

    public function test_rejects_an_email_or_card_number_that_is_already_taken_with_422(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        User::factory()->create(['email' => 'taken@example.com', 'card_number' => 'LIB-0001']);

        $this->postJson(route('api.v1.admin.users.store'), [
            ...self::DETAILS,
            'email' => 'TAKEN@example.com',
            'card_number' => 'LIB-0001',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'card_number']);
    }

    public function test_rejects_missing_details_with_422(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.admin.users.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email', 'phone']);
    }
}
