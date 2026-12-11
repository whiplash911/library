<?php

namespace Tests\Feature\Console\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_a_registered_admin_who_can_log_in(): void
    {
        $this->artisan('app:create-admin', [
            '--email' => 'Head@Library.test',
            '--first-name' => 'Grace',
            '--last-name' => 'Hopper',
            '--password' => 'correct-horse',
        ])->assertSuccessful();

        $admin = User::query()->where('email', 'head@library.test')->sole();
        $this->assertTrue($admin->isRegistered());
        $this->assertTrue($admin->hasRole('admin'));
        $this->postJson(route('api.v1.tokens.store'), [
            'email' => 'head@library.test',
            'password' => 'correct-horse',
            'client' => 'spa',
        ])->assertCreated();
    }

    public function test_fails_without_creating_a_user_when_the_email_is_taken(): void
    {
        User::factory()->create(['email' => 'head@library.test']);

        $this->artisan('app:create-admin', [
            '--email' => 'head@library.test',
            '--first-name' => 'Grace',
            '--last-name' => 'Hopper',
            '--password' => 'correct-horse',
        ])->expectsOutputToContain('Стойността в полето имейл вече е заета.')->assertFailed();

        $this->assertSame(1, User::query()->count());
    }
}
