<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ApiTokenControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registered_user_gets_a_token_named_after_the_client(): void
    {
        $user = User::factory()->create();

        $token = $this->postJson(route('api.v1.tokens.store'), [
            'email' => strtoupper($user->email),
            'password' => 'password',
            'client' => 'mobile',
        ])->assertCreated()->json('token');

        $this->assertSame(['mobile'], $user->tokens()->pluck('name')->all());
        $this->withToken($token)->getJson(route('api.v1.user'))
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_rejects_a_pending_user_with_the_same_error_as_bad_credentials(): void
    {
        $user = User::factory()->pending()->create();

        $this->postJson(route('api.v1.tokens.store'), [
            'email' => $user->email,
            'password' => 'password',
            'client' => 'spa',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => __('auth.failed')]);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_rejects_a_revoked_user(): void
    {
        $user = User::factory()->revoked()->create();

        $this->postJson(route('api.v1.tokens.store'), [
            'email' => $user->email,
            'password' => 'password',
            'client' => 'spa',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => __('auth.failed')]);

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_rejects_a_wrong_password_with_422(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('api.v1.tokens.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
            'client' => 'spa',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email' => __('auth.failed')]);
    }

    public function test_rejects_an_unknown_client_with_422(): void
    {
        $user = User::factory()->create();

        $this->postJson(route('api.v1.tokens.store'), [
            'email' => $user->email,
            'password' => 'password',
            'client' => 'desktop',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['client' => 'The selected client is invalid.']);
    }

    public function test_returns_401_when_no_token_is_provided(): void
    {
        $this->getJson(route('api.v1.user'))->assertUnauthorized();
    }

    public function test_a_web_session_alone_returns_401(): void
    {
        $this->actingAs(User::factory()->create(), 'web')
            ->getJson(route('api.v1.user'))
            ->assertUnauthorized();
    }

    public function test_logging_out_revokes_only_the_current_client_token(): void
    {
        $user = User::factory()->create();
        $spaToken = $user->createToken('spa')->plainTextToken;
        $mobileToken = $user->createToken('mobile')->plainTextToken;

        $this->withToken($spaToken)->deleteJson(route('api.v1.tokens.destroy'))->assertNoContent();

        $this->assertSame(['mobile'], $user->tokens()->pluck('name')->all());
        $this->app['auth']->forgetGuards();
        $this->withToken($mobileToken)->getJson(route('api.v1.user'))->assertOk();
    }

    public function test_a_revoked_users_existing_token_stops_working(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile')->plainTextToken;
        $user->forceFill(['revoked_at' => now()])->save();

        $this->withToken($token)->getJson(route('api.v1.user'))->assertUnauthorized();
    }
}
