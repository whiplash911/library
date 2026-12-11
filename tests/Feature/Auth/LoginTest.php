<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_renders_the_login_page_in_bulgarian_by_default(): void
    {
        config(['library.phone' => '+359 2 123 4567']);

        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('auth/login')
                ->where('library.phone', '+359 2 123 4567')
                ->where('locale', 'bg')
                ->where('supportedLocales', ['bg', 'en'])
                ->where('translations.Sign in', 'Вход'));
    }

    public function test_registered_user_logs_in_and_is_redirected_to_the_home_page(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => strtoupper($user->email),
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_rejects_a_user_who_has_not_completed_registration(): void
    {
        $user = User::factory()->pending()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'Грешен имейл или парола.']);

        $this->assertGuest();
    }

    public function test_rejects_a_user_whose_account_was_revoked(): void
    {
        $user = User::factory()->revoked()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Грешен имейл или парола.']);

        $this->assertGuest();
    }

    public function test_rejects_a_wrong_password_with_a_bulgarian_message(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'Грешен имейл или парола.']);

        $this->assertGuest();
    }

    public function test_rejects_empty_credentials_with_bulgarian_messages(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [])
            ->assertSessionHasErrors([
                'email' => 'Полето имейл е задължително.',
                'password' => 'Полето парола е задължително.',
            ]);
    }

    public function test_there_is_no_self_registration_page(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_logged_in_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
