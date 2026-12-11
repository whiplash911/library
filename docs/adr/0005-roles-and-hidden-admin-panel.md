# 5. Role-based access control and a hidden admin panel

- **Status:** Accepted
- **Date:** 2026-12-10

## Context

Members and library staff use the same application. Staff need an admin panel. Members must not be able to use it, and ideally should not even be able to tell that it exists.

## Decision

**Roles**

- Roles come from `spatie/laravel-permission` (`config/permission.php`).
- The roles are the cases of `App\Enums\UserRole` (`admin`, `member`, guard `web`); `RoleSeeder` creates one per case. New roles are added to the enum.

**Authorization**

- Every action is authorized on the server, with policies and gates (`$user->can()`, `Gate::authorize()`, Form Request `authorize()`) or `role:`/`permission:` middleware. Hiding a button in the UI is never the check.
- Permission rules live in policies (`app/Policies`), and each policy's full matrix is tested in `tests/Feature/Policies`.
- A request for another member's record returns 404, not 403, so ids don't reveal what exists (for example `ReservationPolicy::cancel`).

**Admin panel**

- The panel lives under `/administration` (routes `admin.*`), with its own login page at `/administration/login` (`Admin\AuthenticatedSessionController`) on the same `web` session as members.
- On that login page, members, pending accounts and wrong passwords all get the same error.
- The `EnsureUserIsAdmin` middleware:
    - sends guests to the admin login page;
    - returns **404** to logged-in non-admins and to revoked admins, so the panel stays invisible.

## Consequences

- New admin routes go inside the `EnsureUserIsAdmin` group, and new admin API routes need a policy check.
- Staff are not library patrons: member-only actions such as the reservation cart refuse admins (403).

## Key code

`app/Enums/UserRole.php`, `database/seeders/RoleSeeder.php`, `app/Policies/*`, `app/Http/Middleware/EnsureUserIsAdmin.php`, `app/Http/Controllers/Admin/*`, `routes/web.php`
