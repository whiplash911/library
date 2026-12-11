# 15. Registration survives a failed invitation email

- **Status:** Accepted
- **Date:** 2026-12-11

## Context

Staff register members from the admin panel (and the admin API). Registering creates a pending account and emails a single-use link to complete the registration. Mail can fail: a mail server is down, or, as now, there's no local mail catcher. Before this decision the failure surfaced as a server error after the account was already created, so staff couldn't tell what had happened.

## Decision

**Registration**

- The account is created first and **kept** when the email fails. Its status stays **pending**.
- `SendRegistrationInvitation` catches mail transport errors, reports them to the log and returns `false`. `RegisterUser` returns a `RegistrationResult` with `invitationSent`.
- The website sends staff to the new user's profile with an error. The API answers `201` with `meta.invitation_sent: false`.

**Resending**

- A pending user's profile has a **"Resend registration email"** button (API: `POST /api/v1/admin/users/{user}/invitation`).
- Every resend creates a new token through the `invitations` password broker, which **deletes the user's earlier tokens**, so older links stop working, even when the new email fails.
- A failed resend shows an error on the website and answers `503` from the API.

**Details at registration**

- Staff enter the first name, last name, email and phone (international format; spaces are removed). A card number is optional.
- The same `RegisterUserRequest` serves the website and the API. Adding the required fields changed `v1` in place, allowed once because no mobile app has shipped ([ADR 2](0002-api-first-versioned-api.md)).
- `User::full_name` now returns the name whenever one is set, so pending members show by name.

**Staff pages** (behind `EnsureUserIsAdmin` and `UserPolicy`)

- `GET /administration/users` lists every account, most recently registered or invited first, 10 a page, with a name or email search and status tabs: active, pending, suspended (revoked).
- `GET /administration/users/create` and `POST /administration/users` register a member.
- `GET /administration/users/{user}` shows the profile.

## Consequences

- Until mail works, pending members can't complete registration: see [technical debt](../tech-debt.md).
- Staff must notice the error and resend. Queued, retried notifications are recorded as technical debt.

## Key code

- **Actions:** `app/Actions/{RegisterUser,RegistrationResult,SendRegistrationInvitation,ListAdminUsers}.php`.
- **Enum:** `app/Enums/UserStatus.php`.
- **Controllers:** `app/Http/Controllers/Admin/User*Controller.php`, `app/Http/Controllers/Api/V1/Admin/User*Controller.php`.
- **Pages:** `resources/js/pages/admin/users/*`.
