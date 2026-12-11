# 3. Authentication: Sanctum tokens per client for the API, Fortify sessions for the website

- **Status:** Accepted
- **Date:** 2026-12-09

## Context

API clients (the website app, a mobile app) need their own credentials, which can be revoked one at a time: logging out on a phone should not log the member out on the web. The Inertia website itself works best with a normal browser session.

## Decision

**API: Laravel Sanctum personal access tokens, one per client.**

- Clients log in with `POST /api/v1/tokens` (`email`, `password`, `client`). The token is named after the client, and the allowed clients are the cases of `App\Enums\ApiClient`.
- `DELETE /api/v1/tokens/current` revokes only the token in use.
- Each login creates a new token; earlier tokens stay valid until they're revoked, so a member can use the same client type on several devices.
- API routes sit behind `auth:sanctum`. Session/cookie auth for the API is switched off: `sanctum.guard` and `sanctum.stateful` are empty, so a browser session alone gets 401.
- A token stops working as soon as its user can no longer log in (revoked account). This is enforced in `AppServiceProvider` with `Sanctum::authenticateAccessTokensUsing`.
- Login endpoints are throttled (`throttle:6,1`).

**Website: a session through Laravel Fortify.**

- Login and logout only. `config/fortify.php` enables no features, so there is no registration, password reset or 2FA. The login page is `auth/login`.
- `FortifyServiceProvider::authenticateUsing` refuses pending and revoked accounts (see [ADR 4](0004-library-issued-accounts.md)).
- Admins have their own login page on the same `web` session (see [ADR 5](0005-roles-and-hidden-admin-panel.md)).

## Consequences

- Each client's access can be revoked on its own, and revoking an account cuts off every client at once.
- A new client type means a new `ApiClient` case.
- The website cannot call `/api/v1` with its session; website features use web routes that call the same Actions.

## Key code

`app/Enums/ApiClient.php`, `app/Actions/IssueApiToken.php`, `app/Http/Controllers/Api/V1/ApiTokenController.php`, `config/sanctum.php`, `config/fortify.php`, `app/Providers/{AppServiceProvider,FortifyServiceProvider}.php`
