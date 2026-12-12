# 20. Reservation checkout on the website, and new limits

- **Status:** Accepted
- **Date:** 2026-12-12

## Context

The reservation cart existed only in the API ([ADR 9](0009-reservation-cart.md)); on the website the Reserve button said reservations were coming soon. ADR 9 also limited a member to 5 books in total, across their open reservations and the cart, which the library found too tight.

## Decision

**Limits** (replace ADR 9's limit)

- A reservation, and the cart that becomes one, holds at most `Reservation::MAX_BOOKS` (5) books.
- A member may have at most `library.max_active_reservations` (`LIBRARY_MAX_RESERVATIONS`, 5) **open** reservations (pending or ready). Completed and cancelled ones don't count, and stay visible on the member's profile ([ADR 19](0019-member-profile.md)).
- `CheckBookCanBeReserved` checks both, plus the existing rules (a copy to lend; not already in an open reservation). The cart, checkout and staff adding a book to a reservation use it; staff adding a book only check that reservation's size.
- The API's cart `limits` became `max_books_per_reservation`, `max_open_reservations`, `open_reservations` and `remaining_books` (no app had shipped).

**Website**

- The cart and limits are shared with every page as `reservation` (`BuildReservationState`), only for members who may reserve; guests and staff get null.
- A "Reservation" button in the header opens a side panel: the books, removing each, and "Reserve N books". Checkout goes to the profile's Reservations tab. All-or-nothing errors are listed in the panel.
- A book card's Reserve button adds the book, or removes it when it is already in the cart ("In your reservation"). It is disabled, with the reason in a tooltip, when the book is already reserved, has no copy on the shelf ("Not available"), the member has the most open reservations, or the cart is full.
- Web routes: `POST reservation/books`, `DELETE reservation/books/{book}`, `POST reservation`, using the same actions as the API.

## Consequences

- A member can hold up to 25 books in reservations at once.
- There is no waitlist for books with no copy on the shelf; see [tech debt](../tech-debt.md).
