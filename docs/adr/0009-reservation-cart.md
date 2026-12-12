# 9. Reservation cart stored in the database

- **Status:** Partly superseded by [ADR 14](0014-reservations-group-books-and-staff-manage-them.md) (checkout creates one reservation holding every book; statuses) and [ADR 20](0020-reservation-checkout-on-the-website.md) (limits)
- **Date:** 2026-12-11

## Context

Members want to collect several books and reserve them in one go, like a shopping cart. Unreserved books should stay in the cart for 24 hours. API clients use tokens, not browser sessions, so the cart can't live in the session.

## Decision

**Storage and lifetime**

- One `Cart` per member in the database, with its books in `cart_items`.
- Every change (adding or removing a book) keeps the cart for `Cart::LIFETIME_HOURS` (24) more. The expiry slides with each change.
- An expired cart counts as empty: `FindActiveCart` deletes it when it's next read, and the hourly `model:prune` schedule removes the rest.

**Rules for a book** (`AddBookToCart` and `ReserveCartBooks`)

- The book must have at least one circulating copy.
- The member must not already have an active (pending or ready) reservation for it.
- Active reservations plus the books in the cart can't exceed `library.max_active_reservations` (`LIBRARY_MAX_RESERVATIONS`, default 5).
- Adding a book that's already in the cart changes nothing but the expiry.

**Checkout** (`POST /api/v1/cart/checkout`)

- Creates one `Reservation` holding every book, with status `pending` (`ReservationStatus`), and deletes the cart ([ADR 14](0014-reservations-group-books-and-staff-manage-them.md)).
- All or nothing: if any book fails the rules, nothing is reserved, the cart is kept, and `errors.cart` lists every problem.

**Concurrency**

- Actions that change a member's cart or reservations first lock the member's row (`lockForUpdate()` inside the transaction), so concurrent requests can't break the limit or reserve twice.

**Access**

- Only active members may use the cart (`ReservationPolicy::create`); staff get 403.
- Members cancel their own active reservations with `DELETE /api/v1/reservations/{id}`. The reservation is kept as `cancelled`; another member's reservation returns 404.

**Endpoints**

- `GET` and `DELETE /cart`
- `POST /cart/items`, `DELETE /cart/items/{book}`
- `POST /cart/checkout`
- `GET /reservations`, `DELETE /reservations/{id}`

## Consequences

- Staff handling (ready, completed, cancelled) was built in [ADR 14](0014-reservations-group-books-and-staff-manage-them.md). Copies are assigned to reservations when loans are built.
- The website needs its own routes to use the cart (see [ADR 2](0002-api-first-versioned-api.md)).

## Key code

`app/Models/{Cart,CartItem,Reservation}.php`, `app/Enums/ReservationStatus.php`, `app/Actions/{FindActiveCart,AddBookToCart,RemoveBookFromCart,ReserveCartBooks,CancelReservation}.php`, `app/Policies/ReservationPolicy.php`, `app/Http/Controllers/Api/V1/{Cart,CartItem,CartCheckout,Reservation}Controller.php`, `config/library.php`, `routes/console.php`
