<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Book;
use App\Models\User;

class BookPolicy
{
    /**
     * Determine whether the user can list and search the catalogue as staff.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can open a book's staff record.
     */
    public function view(User $user, Book $book): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can add books to the catalogue.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Determine whether the user can change a book's details.
     */
    public function update(User $user, Book $book): bool
    {
        return $user->hasRole(UserRole::Admin);
    }
}
