<?php

namespace Tests\Feature\Http\Controllers\Api\V1\Admin;

use App\Actions\SendRegistrationInvitation;
use App\Models\User;
use App\Notifications\CompleteRegistrationNotification;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserInvitationControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_resending_emails_a_new_link_and_disables_the_previous_one(): void
    {
        Notification::fake();
        $user = User::factory()->pending()->create();
        app(SendRegistrationInvitation::class)->handle($user);
        $firstToken = $this->sentToken($user);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.admin.users.invitation.store', $user))->assertAccepted();

        Notification::assertSentToTimes($user, CompleteRegistrationNotification::class, 2);
        $this->app['auth']->forgetGuards();
        $this->postJson(route('api.v1.registration.complete'), [
            'token' => $firstToken,
            'email' => $user->email,
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'password' => 'correct-horse',
            'password_confirmation' => 'correct-horse',
        ])->assertUnprocessable()->assertJsonValidationErrors('token');
    }

    public function test_rejects_resending_to_a_registered_user_with_422(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson(route('api.v1.admin.users.invitation.store', $user))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['user' => 'This user has already completed registration.']);

        Notification::assertNothingSent();
    }

    public function test_forbids_members_from_resending_invitations_with_403(): void
    {
        Notification::fake();
        $user = User::factory()->pending()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson(route('api.v1.admin.users.invitation.store', $user))->assertForbidden();

        Notification::assertNothingSent();
    }

    private function sentToken(User $user): string
    {
        $token = null;

        Notification::assertSentTo($user, CompleteRegistrationNotification::class, function (CompleteRegistrationNotification $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        });

        return (string) $token;
    }
}
