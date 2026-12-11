<?php

namespace Tests\Feature\Http\Controllers;

use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class LocaleControllerTest extends TestCase
{
    public function test_switching_to_english_renders_later_pages_in_english(): void
    {
        $this->from(route('login'))
            ->put(route('locale.update'), ['locale' => 'en'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('locale', 'en');

        $this->get(route('login'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('locale', 'en')
                ->where('translations', []));
    }

    public function test_rejects_an_unsupported_language(): void
    {
        $this->from(route('login'))
            ->put(route('locale.update'), ['locale' => 'de'])
            ->assertSessionHasErrors(['locale' => 'Избраната стойност за език е невалидна.'])
            ->assertSessionMissing('locale');
    }
}
