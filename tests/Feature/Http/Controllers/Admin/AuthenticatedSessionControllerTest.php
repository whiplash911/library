<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_renders_the_admin_login_page(): void
    {
        $this->get('/administration/login')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/auth/login')
                ->where('translations.Administrator sign in', 'Вход за администратори'));
    }

    public function test_admin_logs_in_and_is_redirected_to_the_admin_home(): void
    {
        $admin = User::factory()->admin()->create();

        $this->post(route('admin.login.store'), [
            'email' => strtoupper($admin->email),
            'password' => 'password',
        ])->assertRedirect('/administration');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_rejects_a_member_with_the_same_error_as_bad_credentials(): void
    {
        $member = User::factory()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => $member->email, 'password' => 'password'])
            ->assertRedirect(route('admin.login'))
            ->assertSessionHasErrors(['email' => 'Грешен имейл или парола.']);

        $this->assertGuest();
    }

    public function test_rejects_an_admin_who_has_not_completed_registration(): void
    {
        $admin = User::factory()->pending()->admin()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Грешен имейл или парола.']);

        $this->assertGuest();
    }

    public function test_rejects_an_admin_whose_account_was_revoked(): void
    {
        $admin = User::factory()->revoked()->admin()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Грешен имейл или парола.']);

        $this->assertGuest();
    }

    public function test_rejects_a_wrong_password(): void
    {
        $admin = User::factory()->admin()->create();

        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'Грешен имейл или парола.']);

        $this->assertGuest();
    }

    public function test_rejects_empty_credentials_with_bulgarian_messages(): void
    {
        $this->from(route('admin.login'))
            ->post(route('admin.login.store'), [])
            ->assertSessionHasErrors([
                'email' => 'Полето имейл е задължително.',
                'password' => 'Полето парола е задължително.',
            ]);
    }

    public function test_signed_in_admin_skips_the_login_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.home'));
    }

    public function test_admin_logs_out_back_to_the_admin_login_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest();
    }
}
