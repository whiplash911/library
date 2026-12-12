<?php

namespace App\Actions;

use App\Enums\ReservationStatus;
use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Book;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Gather the figures and lists for the admin overview page.
 *
 * Member, book and reservation figures are real. Loans don't exist yet, so
 * that section returns PLACEHOLDER data in the final shape; replace
 * `placeholderOverdueLoans()` with a query when loans are added.
 *
 * @phpstan-type Overview array{
 *     stats: array{
 *         members: array{total: int, addedThisWeek: int},
 *         books: array{total: int, addedThisWeek: int},
 *         reservations: array{open: int, readyForPickup: int},
 *         overdue: array{total: int, oldestDaysLate: int},
 *     },
 *     reservationsToHandle: list<array{id: int, member: string, book: string, booksCount: int, status: string, shelf: string|null}>,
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
                'reservations' => [
                    'open' => Reservation::query()->active()->count(),
                    'readyForPickup' => Reservation::query()->where('status', ReservationStatus::Ready)->count(),
                ],
                'overdue' => [
                    'total' => 5,
                    'oldestDaysLate' => max([0, ...array_column($overdueLoans, 'daysLate')]),
                ],
            ],
            'reservationsToHandle' => $this->reservationsToHandle(),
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
     * Open reservations, most urgent first: ready ones by their pick-up deadline,
     * then pending ones oldest first. A ready reservation whose deadline is today
     * shows as "expires-today"; a pending one as "pull-from-shelf".
     *
     * @return list<array{id: int, member: string, book: string, booksCount: int, status: string, shelf: string|null}>
     */
    private function reservationsToHandle(): array
    {
        $reservations = Reservation::query()
            ->active()
            ->with('user')
            ->withCount('items')
            ->addSelect(['first_book_title' => ReservationItem::query()
                ->select('books.title')
                ->join('books', 'books.id', 'reservation_items.book_id')
                ->whereColumn('reservation_items.reservation_id', 'reservations.id')
                ->orderBy('reservation_items.id')
                ->limit(1),
            ])
            ->orderByRaw('case when status = ? then 0 else 1 end', [ReservationStatus::Ready->value])
            ->orderBy('pickup_by')
            ->oldest()
            ->oldest('id')
            ->limit(5)
            ->get();

        $timezone = config()->string('library.timezone');
        $rows = [];

        foreach ($reservations as $reservation) {
            $rows[] = [
                'id' => $reservation->id,
                'member' => $reservation->user->full_name ?? $reservation->user->email,
                'book' => (string) $reservation->getAttribute('first_book_title'),
                'booksCount' => (int) $reservation->getAttribute('items_count'),
                'status' => match (true) {
                    $reservation->status === ReservationStatus::Pending => 'pull-from-shelf',
                    $reservation->pickup_by?->setTimezone($timezone)->isSameDay(now($timezone)) === true => 'expires-today',
                    default => 'ready',
                },
                'shelf' => null,
            ];
        }

        return $rows;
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
     * The latest catalogue records, with the copies the library holds (lost ones not counted).
     *
     * @return list<array{id: int, title: string, author: string, copies: int, addedAt: string|null}>
     */
    private function recentBooks(): array
    {
        $recentBooks = [];
        $books = Book::query()
            ->with('authors:id,name')
            ->withCount(['countedCopies as copies'])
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
