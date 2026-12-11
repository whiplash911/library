<?php

namespace App\Enums;

/**
 * The roles a user can have (spatie/laravel-permission, guard `web`).
 * `RoleSeeder` creates one role per case.
 */
enum UserRole: string
{
    /** Library staff: the administration area and registering users. */
    case Admin = 'admin';

    /** A library patron: the catalogue, the cart and reservations. */
    case Member = 'member';

    /** The guard every role belongs to. */
    public const string GUARD = 'web';
}
