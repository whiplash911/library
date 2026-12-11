<?php

namespace Tests\Feature\Http\Controllers\Api\V1;

use App\Actions\SendRegistrationInvitation;
use App\Models\User;
use App\Notifications\CompleteRegistrationNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegistrationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_link_completes_registration_and_returns_the_user(): void
    {
        $this->freezeSecond();
        [$user, $token] = $this->invitedUser();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token, ['phone' => '+359888123456']))
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Ada Lovelace')
            ->assertJsonPath('data.phone', '+359888123456')
            ->assertJsonPath('data.is_registered', true);

        $user->refresh();
        $this->assertTrue(Hash::check('correct-horse', (string) $user->password));
        $this->assertTrue($user->registered_at?->equalTo(now()));
        $this->assertTrue($user->email_verified_at?->equalTo(now()));
    }

    public function test_phone_is_optional(): void
    {
        [$user, $token] = $this->invitedUser();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token))
            ->assertOk()
            ->assertJsonPath('data.phone', null);
    }

    public function test_the_email_link_points_to_the_client_registration_page(): void
    {
        [$user, $token] = $this->invitedUser();

        $url = (new CompleteRegistrationNotification($token))->registrationUrl($user);

        $this->assertSame(
            config('app.registration_url').'?token='.$token.'&email='.urlencode($user->email),
            $url,
        );
    }

    public function test_rejects_a_link_older_than_24_hours_with_422(): void
    {
        [$user, $token] = $this->invitedUser();
        $this->travel(24 * 60 + 1)->minutes();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['token' => 'This registration link is invalid or has expired. Ask the library to send you a new one.']);

        $this->assertNull($user->refresh()->registered_at);
    }

    public function test_accepts_a_link_just_before_it_expires(): void
    {
        [$user, $token] = $this->invitedUser();
        $this->travel(24 * 60 - 1)->minutes();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token))->assertOk();
    }

    public function test_rejects_a_link_that_was_already_used_with_422(): void
    {
        [$user, $token] = $this->invitedUser();
        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token))->assertOk();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token, ['password' => 'another-pass', 'password_confirmation' => 'another-pass']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('token');

        $this->assertTrue(Hash::check('correct-horse', (string) $user->refresh()->password));
    }

    public function test_rejects_a_token_issued_for_another_email_with_422(): void
    {
        [, $token] = $this->invitedUser();
        [$otherUser] = $this->invitedUser();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($otherUser, $token))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('token');
    }

    #[TestWith(['0888123456'])]
    #[TestWith(['+359 888 123 456'])]
    #[TestWith(['+0123456789'])]
    public function test_rejects_a_phone_not_in_international_format_with_422(string $phone): void
    {
        [$user, $token] = $this->invitedUser();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token, ['phone' => $phone]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone' => 'Enter the phone number in international format, e.g. +359888123456.']);
    }

    public function test_rejects_a_missing_name_and_unconfirmed_password_with_422(): void
    {
        [$user, $token] = $this->invitedUser();

        $this->postJson(route('api.v1.registration.complete'), $this->payload($user, $token, [
            'first_name' => '',
            'last_name' => '',
            'password_confirmation' => 'something-else',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'first_name' => 'The first name field is required.',
                'last_name' => 'The last name field is required.',
                'password' => 'The password field confirmation does not match.',
            ]);
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function invitedUser(): array
    {
        Notification::fake();
        $user = User::factory()->pending()->create();
        app(SendRegistrationInvitation::class)->handle($user);

        $token = '';
        Notification::assertSentTo($user, CompleteRegistrationNotification::class, function (CompleteRegistrationNotification $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        return [$user, $token];
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(User $user, string $token, array $overrides = []): array
    {
        return [
            'token' => $token,
            'email' => $user->email,
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
            ...$overrides,
        ];
    }
}
