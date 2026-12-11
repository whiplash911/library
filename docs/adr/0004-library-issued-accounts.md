# 4. Library-issued accounts with invitation links

- **Status:** Accepted
- **Date:** 2026-12-09

## Context

A member account is like a library card: the library issues it in person. Nobody may sign themselves up, but the member should choose their own password and enter their own details.

## Decision

1. **The admin registers the member.** An admin calls `POST /api/v1/admin/users` with an email and an optional physical `card_number`, which may be blank. This creates a _pending_ user with no name or password (`RegisterUser`).
2. **The member gets an invitation email** (`CompleteRegistrationNotification`). It links to `config('app.registration_url')` (`REGISTRATION_URL`) with `token` and `email` in the URL.
3. **The member's client finishes the registration.** It posts the token and email, plus first name, last name, password and an optional phone (international format), to `POST /api/v1/registration/complete` (`CompleteRegistration`).
4. **How the link behaves:**
    - The tokens use the `invitations` password broker in `config/auth.php`, with their own `user_invitation_tokens` table, so an invitation and a password reset never overwrite each other.
    - The link is single-use and expires after 24 hours (`expire` 1440).
    - An admin can resend it (`POST /api/v1/admin/users/{user}/invitation`), which stops the old link working.
5. **Revoking.** An admin revokes an account by setting `revoked_at`. Revoked users can't log in anywhere, and their API tokens stop working.
6. **Login checks:**
    - Only registered, non-revoked users can log in. Always check with `User::active()` (query) or `$user->canLogIn()` (model).
    - Lists use the scopes `registered()`, `pending()` and `revoked()`.
7. **The first admin** is created with `php artisan app:create-admin`.

## Consequences

- There are no registration or password-reset pages on the website (Fortify features are off).
- Every new login path must use `canLogIn()` or `active()`.
- A member who forgets their password currently needs the library to help. A reset flow would need its own decision.

## Key code

`app/Actions/{RegisterUser,SendRegistrationInvitation,CompleteRegistration}.php`, `app/Models/User.php`, `app/Http/Controllers/Api/V1/{RegistrationController,Admin/UserController,Admin/UserInvitationController}.php`, `config/auth.php` (`invitations`), `app/Console/Commands/CreateAdmin.php`
