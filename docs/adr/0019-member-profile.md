# 19. Member profile: reservations and loans

- **Status:** Accepted
- **Date:** 2026-12-12

## Context

Members could sign in on the website but couldn't see what they had reserved or borrowed, or when books were due back. The API let members cancel a reservation even after staff had set its books aside.

## Decision

- **One profile page** (`/profile`, signed-in users) in the warm public theme, with two tabs: **Loans** (default) and **Reservations**. Only the open tab's list is loaded, 10 a page with "Show more".
- **Loans** list open loans first, soonest return date first (so overdue ones lead), then returned ones. Each shows its books and whether each is back, lost or still out. An overdue loan is red with the days late, and the page shows a notice while any loan is overdue.
- **Reservations** list pending and ready ones first, then the rest, newest first, with their books and dates.
- **Members cancel only pending reservations** (`CancelMemberReservation`), on the website and in the API (`DELETE /api/v1/reservations/{id}` answers 422 for a ready one). Once the books are ready for pick-up, only staff can cancel, from the admin panel (`CancelReservation` through `ChangeReservationStatus`).
- **Member loan API:** `GET /api/v1/loans` returns the member's own loans (`LoanResource`), in the same order as the page. It shows no staff names or copy numbers.

## Consequences

- The mobile app must stop offering "Cancel" for ready reservations.
- Members still aren't reminded before a return date; see [tech debt](../tech-debt.md).
