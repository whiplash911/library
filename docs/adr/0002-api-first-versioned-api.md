# 2. API-first: one versioned API shared by all clients

- **Status:** Accepted
- **Date:** 2026-12-09

## Context

Several clients will use the library's data: this website (an Inertia single-page app) and a mobile app, maybe more later. The rules (who may reserve, how many books) must be identical for every client, and the API must be able to change without breaking installed mobile apps.

## Decision

- **Versioning:** all JSON endpoints live under `/api/v1` in `routes/api.php`, with route names `api.v1.*` and controllers in `App\Http\Controllers\Api\V1`. A breaking change gets a new version, not an edit to `v1`.
- **Business logic** goes in single-purpose Action classes (`app/Actions`, method `handle()`), which both the API controllers and the website controllers call. Controllers only handle the request: authorize, validate, call the Action, return the response.
- **Validation** goes in Form Requests; **output** goes through Eloquent API Resources (`app/Http/Resources`), never raw models.
- **Features without a screen** are built as API endpoints first. The website gets its own Inertia routes later, reusing the same Actions.

## Consequences

- One place for each rule, tested once through the API and reused by the website.
- The website (session login, see [ADR 3](0003-authentication-tokens-and-sessions.md)) cannot call the token-only API directly, so it needs thin web controllers around the same Actions.

## Key code

`routes/api.php`, `app/Actions/*`, `app/Http/Controllers/Api/V1/*`, `app/Http/Resources/*`, `app/Http/Requests/*`
