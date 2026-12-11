# 13. Tests after acceptance, no localisation tests

- **Status:** Accepted (supersedes [ADR 11](0011-testing-approach.md))
- **Date:** 2026-12-11

## Context

Following ADR 11, every validation rule's message was asserted in Bulgarian, and features got their tests while they were still changing. That made the suite large and brittle:

- rewording a message broke tests that said nothing about behaviour;
- tests written before the user had seen a feature were rewritten when it changed.

## Decision

**When tests are written**

- For a new feature: build it, show it to the user, and write its tests once the user accepts how it works, in the same PR.
- Refactors that don't change behaviour need no new tests; the existing suite must still pass.

**What tests assert**

- Behaviour, never translated wording.
    - A validation test asserts which **field** failed: `assertJsonValidationErrors('book_id')` or `assertSessionHasErrors('email')`, not the message.
    - A list of problems is checked by its count.
- There is **exactly one localisation test**: switching the website to English renders later pages in English (`LocaleControllerTest`). No other test sends `Accept-Language` or checks translations.
- Security wording is the one exception. Where the same error must hide which check failed (pending, revoked or wrong password), the test compares against `__('auth.failed')`, never a literal.

**Carried over from ADR 11**

- PHPUnit feature tests, using `LazilyRefreshDatabase` on in-memory SQLite (`phpunit.xml`, locale `bg`).
- Unit tests only for logic that doesn't need the framework.
- Test files mirror the class path. Names state the result and its cause, with the status code for API errors.
- Endpoint tests cover guests (401 for the API, a redirect for the website), one refused role, each validation rule (by field) and the happy path. Full permission matrices live in the policy tests.
- Write tests assert the response and the database; failure paths assert nothing changed.
- Tests that depend on time freeze it.
- `composer ci:check` must pass before merging.

## Consequences

- Translations are checked by review (the `code-reviewer` agent looks for missing `lang/bg.json` keys), not by tests.
- A feature's PR may carry its tests in a later commit, after the user's acceptance.
- These limits of SQLite still apply: `lockForUpdate()` is ignored, and `LIKE` ignores case only for Latin letters.

## Key code

`phpunit.xml`, `tests/Feature/**`, `tests/Feature/Http/Controllers/LocaleControllerTest.php`
