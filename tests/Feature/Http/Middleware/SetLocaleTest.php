<?php

namespace Tests\Feature\Http\Middleware;

use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class SetLocaleTest extends TestCase
{
    #[TestWith(['en', 'The email field is required.'])]
    #[TestWith(['bg', 'Полето имейл е задължително.'])]
    #[TestWith(['de', 'Полето имейл е задължително.'])]
    public function test_api_responds_in_the_requested_language_falling_back_to_bulgarian(string $acceptLanguage, string $expectedMessage): void
    {
        $this->postJson(route('api.v1.tokens.store'), [], ['Accept-Language' => $acceptLanguage])
            ->assertJsonValidationErrors(['email' => $expectedMessage]);
    }

    public function test_website_ignores_the_browser_language_and_uses_bulgarian(): void
    {
        $this->get(route('login'), ['Accept-Language' => 'en'])
            ->assertInertia(fn (AssertableInertia $page) => $page->where('locale', 'bg'));
    }
}
