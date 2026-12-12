# 8. Catalogue model: records, copies and availability

- **Status:** Accepted; formats, copies and availability changed by [17](0017-staff-manage-the-catalogue-books-have-no-format.md)
- **Date:** 2026-12-11

## Context

Members browse titles, but the library lends physical items. The same title can exist in several languages and formats (print, large print, audiobook), and popular titles have several copies.

## Decision

**Models**

- A `Book` is one catalogue record: a physical book in one language (no format since ADR 17). Its `created_at` is the date it was added to the catalogue, and `cover_image` is a path under `public/`: dummy SVGs in `public/images/covers`, or uploads in `public/storage/covers` (ADR 17).
- `authors` are a many-to-many ordered by the pivot `position`, which is the credit order.
- `genres` have a `slug`, which is the catalogue filter value. `GenreSeeder` seeds them from `ListCatalogueBooks::GENRES`.
- `copies` are `BookCopy` records with a `CopyStatus`: free, circulating (on loan) or lost (ADR 17).

**Availability**

- `Book::availableCopies()` are the free copies; `copies_available` counts them.
- `Book::countedCopies()` are the copies the library holds (not lost).

**Catalogue page** (`/`, route `home`)

- `CatalogueController` reads the query filters `q`, `genre`, `language`, `added`, `available` and `sort`. Unknown values are ignored.
- `ListCatalogueBooks` queries 24 books a page with `Book::withCatalogueDetails()`, which loads authors, genres and `copies_available`.
- The books are sent as an `Inertia::scroll` prop that the "Show more books" button appends to; `total` is the match count.
- Search uses `LIKE`, so it ignores case in MySQL but only for Latin letters in the SQLite tests.
- The Reserve and Join waitlist buttons send guests to the login page, and show logged-in users a "coming soon" message until the website uses the cart.

## Consequences

- Loans must link to a `BookCopy`. Introducing them changes `copies_available` and needs its own ADR.

## Key code

`app/Models/{Book,BookCopy,Author,Genre}.php`, `app/Enums/CopyStatus.php`, `app/Actions/ListCatalogueBooks.php`, `app/Http/Controllers/CatalogueController.php`, `app/Http/Resources/CatalogueBookResource.php`, `database/seeders/{BookSeeder,GenreSeeder}.php`
