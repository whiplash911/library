# 11. Testing approach

- **Status:** Superseded by [ADR 13](0013-tests-after-acceptance-no-localisation-tests.md)
- **Date:** 2026-12-11

## Context

Most behaviour is reachable through HTTP: API endpoints and Inertia pages. Tests should prove that behaviour, stay fast, and follow the project's `testing-best-practices` skill.

## Decision

**Tools and setup**

- PHPUnit (not Pest) feature tests, using `LazilyRefreshDatabase` on in-memory SQLite (`phpunit.xml`) in the `bg` locale.
- Unit tests only for logic that doesn't need the framework.

**Layout and names**

- Test files mirror the class path: `tests/Feature/Http/Controllers/Api/V1/CartControllerTest.php` tests `CartController`.
- Names say the result and its cause, and include the status code for API errors, as in `test_rejects_an_empty_cart_with_422`.

**Coverage**

- Endpoint tests cover:
    - guests: 401 for the API, a redirect for the website;
    - one refused role;
    - each validation rule's message, in Bulgarian;
    - the happy path.
- The full permission matrix lives in the policy tests.
- Write tests assert the response and the database. On failure they assert that nothing changed.
- Tests that depend on time freeze it (`freezeSecond()`, `travelTo()`).

**Before merging**

- `composer ci:check` must pass. It runs the same checks as CI: lint, type checks, PHPStan, Pint and the full test suite.

## Consequences

- SQLite ignores `lockForUpdate()`, so locking is not covered by tests and is checked by review.
- SQLite's `LIKE` ignores case only for Latin letters, which differs from MySQL.

## Key code

`phpunit.xml`, `tests/Feature/**`, `tests/TestCase.php`, `.github/workflows/tests.yml`
