<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Find members who may borrow books, for choosing a loan's member.
 */
class SearchMembers
{
    /** The most members one search returns. */
    public const int LIMIT = 10;

    /**
     * Active members whose name, email or card number matches, alphabetically.
     *
     * @return Collection<int, User>
     */
    public function handle(string $search): Collection
    {
        return User::query()
            ->active()
            ->matching($search)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(self::LIMIT)
            ->get(['id', 'first_name', 'last_name', 'email', 'card_number']);
    }
}
