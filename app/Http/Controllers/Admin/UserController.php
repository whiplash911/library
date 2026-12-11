<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ListAdminUsers;
use App\Actions\RegisterUser;
use App\Enums\ReservationStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RegisterUserRequest;
use App\Http\Resources\AdminUserResource;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Every library account, most recently registered or invited first, with
     * a search and status tabs.
     */
    public function index(Request $request, ListAdminUsers $listAdminUsers): Response
    {
        Gate::authorize('viewAny', User::class);

        $filters = [
            'search' => $request->string('search')->trim()->limit(100, '')->value(),
            'status' => UserStatus::tryFrom($request->string('status')->value())?->value,
        ];

        return Inertia::render('admin/users/index', [
            'users' => AdminUserResource::collection($listAdminUsers->handle($filters)),
            'counts' => $listAdminUsers->counts($filters['search']),
            'filters' => $filters,
        ]);
    }

    /**
     * The form to register a new member.
     */
    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('admin/users/create');
    }

    /**
     * Register a member. The account is kept even when the invitation email
     * can't be sent; staff then land on the profile to resend it.
     */
    public function store(RegisterUserRequest $request, RegisterUser $registerUser): RedirectResponse
    {
        /** @var array{first_name: string, last_name: string, email: string, phone: string, card_number?: string|null} $attributes */
        $attributes = $request->validated();
        $result = $registerUser->handle($attributes);
        $user = $result->user;

        if (! $result->invitationSent) {
            Inertia::flash('invitation_failed', true);
            Inertia::flash('toast', ['type' => 'error', 'message' => __('The registration email couldn’t be sent.')]);

            return to_route('admin.users.show', $user);
        }

        Inertia::flash('registered', ['id' => $user->id, 'name' => $user->full_name, 'email' => $user->email]);

        return to_route('admin.users.create');
    }

    /**
     * One account: details, registration state and reservations.
     */
    public function show(User $user): Response
    {
        Gate::authorize('view', $user);

        $user->load('roles')->loadCount([
            'reservations as active_reservations_count' => fn ($reservations) => $reservations->whereIn('status', ReservationStatus::active()),
        ]);

        return Inertia::render('admin/users/show', [
            'user' => AdminUserResource::make($user)->resolve(),
            'activeReservations' => (int) $user->getAttribute('active_reservations_count'),
            'invitation' => $user->isRegistered() ? null : $this->invitation($user),
        ]);
    }

    /**
     * When the pending user's current invitation was sent, and whether its link has expired.
     *
     * @return array{sent_at: string|null, expired: bool}
     */
    private function invitation(User $user): array
    {
        $broker = config()->array('auth.passwords.invitations');
        $createdAt = DB::table($broker['table'])->where('email', $user->email)->value('created_at');

        if (! is_string($createdAt)) {
            return ['sent_at' => null, 'expired' => true];
        }

        $sentAt = CarbonImmutable::parse($createdAt);

        return [
            'sent_at' => $sentAt->toIso8601String(),
            'expired' => $sentAt->addMinutes((int) $broker['expire'])->isPast(),
        ];
    }
}
