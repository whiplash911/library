<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Enums\CopyStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OverviewControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guests_are_redirected_to_the_admin_login_page(): void
    {
        $this->get('/administration')->assertRedirect(route('admin.login'));
    }

    public function test_returns_404_to_members_so_the_admin_area_stays_hidden(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.home'))
            ->assertNotFound();
    }

    public function test_returns_404_to_a_signed_in_admin_whose_account_was_revoked(): void
    {
        $this->actingAs(User::factory()->revoked()->admin()->create())
            ->get(route('admin.home'))
            ->assertNotFound();
    }

    public function test_admin_sees_real_member_figures_and_the_newest_members(): void
    {
        $this->freezeSecond();
        $memberRole = Role::findOrCreate(UserRole::Member, UserRole::GUARD);
        User::factory()->create(['registered_at' => now()->subMonth()])->assignRole($memberRole);
        $newest = User::factory()->create(['first_name' => 'Ð”Ð°Ð½Ð¸ÐµÐ»Ð°', 'last_name' => 'Ð¢Ð¾Ð´Ð¾Ñ€Ð¾Ð²Ð°', 'registered_at' => now()])->assignRole($memberRole);
        User::factory()->pending()->create()->assignRole($memberRole);
        User::factory()->revoked()->create()->assignRole($memberRole);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.home'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('admin/overview')
                ->where('stats.members', ['total' => 2, 'addedThisWeek' => 1])
                ->has('newMembers', 2)
                ->where('newMembers.0', [
                    'id' => $newest->id,
                    'fullName' => 'Ð”Ð°Ð½Ð¸ÐµÐ»Ð° Ð¢Ð¾Ð´Ð¾Ñ€Ð¾Ð²Ð°',
                    'firstName' => 'Ð”Ð°Ð½Ð¸ÐµÐ»Ð°',
                    'lastName' => 'Ð¢Ð¾Ð´Ð¾Ñ€Ð¾Ð²Ð°',
                    'joinedAt' => now()->toIso8601String(),
                ])
                ->has('reservationsToHandle', 0)
                ->has('overdueLoans', 3)
                ->where('stats.overdue.oldestDaysLate', 9));
    }

    public function test_admin_sees_real_book_figures_and_the_latest_books(): void
    {
        $old = Book::factory()->create(['created_at' => now()->subMonth()]);
        $latest = Book::factory()->create(['title' => 'ÐŸÐ¾Ð´ Ð¸Ð³Ð¾Ñ‚Ð¾', 'created_at' => now()]);
        $latest->authors()->attach(Author::factory()->create(['name' => 'Ð˜Ð²Ð°Ð½ Ð’Ð°Ð·Ð¾Ð²']), ['position' => 0]);
        BookCopy::factory()->for($latest)->count(2)->create();
        BookCopy::factory()->for($latest)->status(CopyStatus::Lost)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.home'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('stats.books', ['total' => 2, 'addedThisWeek' => 1])
                ->has('recentBooks', 2)
                ->where('recentBooks.0', [
                    'id' => $latest->id,
                    'title' => 'ÐŸÐ¾Ð´ Ð¸Ð³Ð¾Ñ‚Ð¾',
                    'author' => 'Ð˜Ð²Ð°Ð½ Ð’Ð°Ð·Ð¾Ð²',
                    'copies' => 2,
                    'addedAt' => $latest->created_at?->toIso8601String(),
                ])
                ->where('recentBooks.1.id', $old->id));
    }
}
