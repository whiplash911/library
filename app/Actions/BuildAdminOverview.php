<?php

namespace App\Actions;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Book;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gather the figures and lists for the admin overview page.
 *
 * Member and book figures are real. Reservations and loans don't exist yet, so
 * those sections return PLACEHOLDER data in the final shape; replace each
 * `placeholder*()` method with a query when the models are added.
 *
 * @phpstan-type Overview array{
 *     stats: array{
 *         members: array{total: int, addedThisWeek: int},
 *         books: array{total: int, addedThisWeek: int},
 *         reservations: array{open: int, readyForPickup: int},
 *         overdue: array{total: int, oldestDaysLate: int},
 *     },
 *     reservationsToHandle: list<array{id: int, member: string, book: string, status: string, shelf: string|null}>,
 *     overdueLoans: list<array{id: int, member: string, book: string, daysLate: int}>,
 *     recentBooks: list<array{id: int, title: string, author: string, copies: int, addedAt: string|null}>,
 *     newMembers: list<array{id: int, fullName: string|null, firstName: string|null, lastName: string|null, joinedAt: string|null}>,
 * }
 */
class BuildAdminOverview
{
    /**
     * @return Overview
     */
    public function handle(): array
    {
        $overdueLoans = $this->placeholderOverdueLoans();

        return [
            'stats' => [
                'members' => [
                    'total' => $this->members()->count(),
                    'addedThisWeek' => $this->members()->where('registered_at', '>=', now()->subWeek())->count(),
                ],
                'books' => [
                    'total' => Book::query()->count(),
                    'addedThisWeek' => Book::query()->where('created_at', '>=', now()->subWeek())->count(),
                ],
                'reservations' => ['open' => 37, 'readyForPickup' => 8],
                'overdue' => [
                    'total' => 5,
                    'oldestDaysLate' => max([0, ...array_column($overdueLoans, 'daysLate')]),
                ],
            ],
            'reservationsToHandle' => $this->placeholderReservations(),
            'overdueLoans' => $overdueLoans,
            'recentBooks' => $this->recentBooks(),
            'newMembers' => $this->newMembers(),
        ];
    }

    /**
     * Registered members (not staff).
     *
     * @return Builder<User>
     */
    private function members(): Builder
    {
        return User::query()
            ->active()
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', UserRole::Member));
    }

    /**
     * @return list<array{id: int, fullName: string|null, firstName: string|null, lastName: string|null, joinedAt: string|null}>
     */
    private function newMembers(): array
    {
        $newMembers = [];

        foreach ($this->members()->latest('registered_at')->latest('id')->limit(3)->get() as $member) {
            $newMembers[] = [
                'id' => $member->id,
                'fullName' => $member->full_name,
                'firstName' => $member->first_name,
                'lastName' => $member->last_name,
                'joinedAt' => $member->registered_at?->toIso8601String(),
            ];
        }

        return $newMembers;
    }

    /**
     * @return list<array{id: int, member: string, book: string, status: string, shelf: string|null}>
     */
    private function placeholderReservations(): array
    {
        return [
            ['id' => 1, 'member' => 'Мария Петрова', 'book' => 'The Time Machine', 'status' => 'ready', 'shelf' => 'H-12'],
            ['id' => 2, 'member' => 'Георги Иванов', 'book' => 'Middlemarch', 'status' => 'expires-today', 'shelf' => null],
            ['id' => 3, 'member' => 'Елена Димитрова', 'book' => 'Под игото', 'status' => 'pull-from-shelf', 'shelf' => null],
            ['id' => 4, 'member' => 'Николай Георгиев', 'book' => 'Pride and Prejudice', 'status' => 'pull-from-shelf', 'shelf' => null],
        ];
    }

    /**
     * @return list<array{id: int, member: string, book: string, daysLate: int}>
     */
    private function placeholderOverdueLoans(): array
    {
        return [
            ['id' => 1, 'member' => 'Елена Димитрова', 'book' => 'The Histories', 'daysLate' => 9],
            ['id' => 2, 'member' => 'Петър Стоянов', 'book' => 'Leaves of Grass', 'daysLate' => 4],
            ['id' => 3, 'member' => 'Николай Георгиев', 'book' => 'Meditations', 'daysLate' => 2],
        ];
    }

    /**
     * The latest catalogue records, with their circulating copies.
     *
     * @return list<array{id: int, title: string, author: string, copies: int, addedAt: string|null}>
     */
    private function recentBooks(): array
    {
        $recentBooks = [];
        $books = Book::query()
            ->with('authors:id,name')
            ->withCount(['circulatingCopies as copies'])
            ->latest()
            ->latest('id')
            ->limit(3)
            ->get();

        foreach ($books as $book) {
            $recentBooks[] = [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->authors->map(fn (Author $author): string => $author->name)->join(', '),
                'copies' => (int) $book->getAttribute('copies'),
                'addedAt' => $book->created_at?->toIso8601String(),
            ];
        }

        return $recentBooks;
    }
}
