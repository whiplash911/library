<?php

namespace App\Enums;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Where a library account stands, as staff see it.
 */
enum UserStatus: string
{
    /** Registration completed and the account may log in. */
    case Active = 'active';

    /** Invited, but registration isn't completed yet. */
    case Pending = 'pending';

    /** The library revoked the account. */
    case Suspended = 'suspended';

    public static function of(User $user): self
    {
        return match (true) {
            $user->isRevoked() => self::Suspended,
            $user->isRegistered() => self::Active,
            default => self::Pending,
        };
    }

    /**
     * Limit a user query to accounts with this status.
     *
     * @param  Builder<User>  $users
     * @return Builder<User>
     */
    public function scope(Builder $users): Builder
    {
        return match ($this) {
            self::Active => $users->whereNotNull('registered_at')->whereNull('revoked_at'),
            self::Pending => $users->whereNull('registered_at')->whereNull('revoked_at'),
            self::Suspended => $users->whereNotNull('revoked_at'),
        };
    }

    /**
     * The English label, also the translation key.
     */
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Pending => 'Pending verification',
            self::Suspended => 'Suspended',
        };
    }
}
