<?php

namespace App\Actions;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * List library accounts (members and staff) for staff, most recently
 * registered or invited first, a page at a time.
 *
 * @phpstan-type AdminUserFilters array{search: string, status: string|null}
 */
class ListAdminUsers
{
    /** Users per page. */
    public const int PER_PAGE = 10;

    /**
     * Each user comes with their roles.
     *
     * @param  AdminUserFilters  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function handle(array $filters): LengthAwarePaginator
    {
        return $this->search($filters['search'])
            ->with('roles')
            ->when($filters['status'], fn (Builder $users, string $status) => UserStatus::from($status)->scope($users))
            ->orderByRaw('coalesce(registered_at, created_at) desc')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    /**
     * How many users match the search, in total and by status, for the status tabs.
     *
     * @return array{all: int, active: int, pending: int, suspended: int}
     */
    public function counts(string $search): array
    {
        $counts = $this->search($search)
            ->toBase()
            ->selectRaw('count(*) as all_users')
            ->selectRaw('sum(case when registered_at is not null and revoked_at is null then 1 else 0 end) as active')
            ->selectRaw('sum(case when registered_at is null and revoked_at is null then 1 else 0 end) as pending')
            ->selectRaw('sum(case when revoked_at is not null then 1 else 0 end) as suspended')
            ->first();

        return [
            'all' => (int) ($counts->all_users ?? 0),
            'active' => (int) ($counts->active ?? 0),
            'pending' => (int) ($counts->pending ?? 0),
            'suspended' => (int) ($counts->suspended ?? 0),
        ];
    }

    /**
     * Users whose first name, last name or email contains every word of the search,
     * so "Мария Петрова" finds her.
     *
     * @return Builder<User>
     */
    private function search(string $search): Builder
    {
        $words = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return User::query()->when($words !== [], function (Builder $users) use ($words): void {
            foreach ($words as $word) {
                $like = '%'.addcslashes($word, '\\%_').'%';
                $users->where(fn (Builder $matches) => $matches
                    ->whereLike('first_name', $like)
                    ->orWhereLike('last_name', $like)
                    ->orWhereLike('email', $like));
            }
        });
    }
}
