<?php

namespace App\Models;

use App\Enums\ReservationStatus;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * A library patron or staff member.
 *
 * An admin creates the account with an email address only ("pending").
 * The patron completes it through the emailed invitation link, which
 * sets their name, password and optional phone, and stamps `registered_at`.
 * Only registered users may log in, and only until the library revokes the
 * account (`revoked_at`), for example when a membership ends.
 *
 * @property int $id
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string $email
 * @property string|null $phone
 * @property string|null $card_number
 * @property CarbonImmutable|null $email_verified_at
 * @property string|null $password
 * @property CarbonImmutable|null $registered_at
 * @property CarbonImmutable|null $revoked_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read string|null $full_name
 */
#[Fillable(['first_name', 'last_name', 'email', 'phone', 'card_number', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'registered_at' => 'datetime',
            'revoked_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The reservation cart, if the member has started one. It may have expired.
     *
     * @return HasOne<Cart, $this>
     */
    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    /**
     * @return HasMany<Reservation, $this>
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * The member's loans.
     *
     * @return HasMany<Loan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    /**
     * The books in the member's reservations. Chain `->whereIn('reservations.status', …)`
     * or use `activeReservedBooks()` for the ones that still hold a place.
     *
     * @return HasManyThrough<ReservationItem, Reservation, $this>
     */
    public function reservationItems(): HasManyThrough
    {
        return $this->hasManyThrough(ReservationItem::class, Reservation::class);
    }

    /**
     * Books in the member's pending or ready reservations: they count towards
     * `library.max_active_reservations`.
     *
     * @return HasManyThrough<ReservationItem, Reservation, $this>
     */
    public function activeReservedBooks(): HasManyThrough
    {
        return $this->reservationItems()->whereIn('reservations.status', ReservationStatus::active());
    }

    /**
     * Whether the user has completed registration and may log in.
     */
    public function isRegistered(): bool
    {
        return $this->registered_at !== null;
    }

    /**
     * Whether the library has revoked the account.
     */
    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    /**
     * Whether the user may log in: registration completed and not revoked.
     */
    public function canLogIn(): bool
    {
        return $this->isRegistered() && ! $this->isRevoked();
    }

    /**
     * The user's first and last name, or null when none was given (members
     * invited before staff entered names at registration).
     *
     * @return Attribute<non-empty-string|null, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(function (): ?string {
            $name = trim("{$this->first_name} {$this->last_name}");

            return $name === '' ? null : $name;
        });
    }

    /**
     * Emails are stored trimmed and in lowercase, so logins match however they're typed.
     *
     * @return Attribute<never, string>
     */
    protected function email(): Attribute
    {
        return Attribute::set(fn (string $value): string => Str::lower(trim($value)));
    }

    /**
     * Users whose name, email or card number contains every word of the search.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function matching(Builder $query, string $search): void
    {
        $words = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            $like = '%'.addcslashes($word, '\\%_').'%';
            $query->where(fn (Builder $matches) => $matches
                ->whereLike('first_name', $like)
                ->orWhereLike('last_name', $like)
                ->orWhereLike('email', $like)
                ->orWhereLike('card_number', $like));
        }
    }

    /**
     * Scope the query to users who have not completed registration.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('registered_at');
    }

    /**
     * Scope the query to users who have completed registration.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function registered(Builder $query): void
    {
        $query->whereNotNull('registered_at');
    }

    /**
     * Scope the query to users who may log in: registered and not revoked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNotNull('registered_at')->whereNull('revoked_at');
    }

    /**
     * Scope the query to users whose account the library has revoked.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function revoked(Builder $query): void
    {
        $query->whereNotNull('revoked_at');
    }
}
