# 14. Reservations group books; staff manage them

- **Status:** Accepted (partly supersedes [ADR 9](0009-reservation-cart.md): checkout and the reservation's shape)
- **Date:** 2026-12-11

## Context

Under ADR 9, checkout created one reservation per book. Staff need a single reservation they can open to see what a member reserved, add or remove books, and move it through pick-up. Grouping per-book rows in the UI would have to guess which rows belong together, and statuses would differ book by book.

## Decision

**Model**

- A `Reservation` is the header: the member, the status and the date of each status.
- `reservation_items` holds its books (unique per reservation). Copies are assigned when loans are built.
- Checkout (`ReserveCartBooks`) creates **one** reservation holding every book in the cart.

**Statuses** (`ReservationStatus`)

- There are four: `pending`, `ready` (waiting at the desk until `pickup_by`), `completed` (picked up) and `cancelled`.
- Allowed moves (`allowedNext()`):
    - pending → ready, completed or cancelled;
    - ready → completed or cancelled.
    - Completed and cancelled are final.
- Marking a reservation ready sets `pickup_by` to the end of the day `library.pickup_days` (default 3) days later.
- Dates are stored in UTC, but calendar days follow the library's clock (`library.timezone`, default `Europe/Sofia`). This covers the last pick-up day, the list's date filters and "today" on the overview.
- `expired` was dropped: staff cancel a reservation that wasn't picked up. Automatic expiry can come later.

**Rules for books** (`CheckBookCanBeReserved`, shared by the cart and staff)

- The book needs a circulating copy.
- The member mustn't already hold it in an active reservation.
- The **books** in active reservations, plus the cart, stay within `library.max_active_reservations`.
- Staff add and remove books only while a reservation is active. The last book can't be removed: staff cancel the reservation instead.

**Staff pages** (website, behind `EnsureUserIsAdmin` and `ReservationPolicy::manage`)

- `GET /administration/reservations` lists reservations, newest first, filtered by member text, status, and placed from/to dates.
- `GET /administration/reservations/{id}` shows one reservation. Changes go to `POST …/books`, `DELETE …/books/{book}` and `PUT …/status`, and the controllers redirect back with a toast.

**API**

- `GET /api/v1/reservations`, `POST /api/v1/cart/checkout` and `DELETE /api/v1/reservations/{id}` now return reservations with a `books` list instead of a `book`.
- `collected_at` became `completed_at`.
- This changed `v1` in place, which [ADR 2](0002-api-first-versioned-api.md) normally forbids. It was allowed once because no mobile app had shipped. Later breaking changes need a new version.

## Consequences

- Cancelling (by the member or by staff) cancels every book in the reservation.
- The admin overview's reservation figures and "Reservations to handle" list now use real data.
- Staff actions have only web routes for now. If a staff mobile app comes, the same Actions get `api/v1/admin` endpoints.

## Key code

- **Models and enum:** `app/Models/{Reservation,ReservationItem}.php`, `app/Enums/ReservationStatus.php`.
- **Actions:** `app/Actions/{CheckBookCanBeReserved,ReserveCartBooks,ListAdminReservations,AddBookToReservation,RemoveBookFromReservation,ChangeReservationStatus}.php`.
- **Controllers:** `app/Http/Controllers/Admin/Reservation*Controller.php`.
- **Pages:** `resources/js/pages/admin/reservations/*`.
- **Seeder:** `database/seeders/ReservationSeeder.php`.
