# 8. Catalogue model: records, copies and availability

- **Status:** Accepted
- **Date:** 2026-12-11

## Context

Members browse titles, but the library lends physical items. The same title can exist in several languages and formats (print, large print, audiobook), and popular titles have several copies.

## Decision

**Models**

- A `Book` is one catalogue record: a title in one language and one `BookFormat`. Its `created_at` is the date it was added to the catalogue, and `cover_image` is a path under `public/` (dummy SVGs in `public/images/covers` for now).
- `authors` are a many-to-many ordered by the pivot `position`, which is the credit order.
- `genres` have a `slug`, which is the catalogue filter value. `GenreSeeder` seeds them from `ListCatalogueBooks::GENRES`.
- `copies` are `BookCopy` records, each with a unique `barcode` and a `CopyStatus` (circulating, in repair, lost, withdrawn).

**Availability**

- `Book::circulatingCopies()` is the lending collection.
- Whether a copy is out on loan will come from loans, not from `CopyStatus`. Until loans exist, `copies_available` counts circulating copies.

**Catalogue page** (`/`, route `home`)

- `CatalogueController` reads the query filters `q`, `genre`, `format`, `language`, `added`, `available` and `sort`. Unknown values are ignored.
- `ListCatalogueBooks` queries 24 books a page with `Book::withCatalogueDetails()`, which loads authors, genres and `copies_available`.
- The books are sent as an `Inertia::scroll` prop that the "Show more books" button appends to; `total` is the match count.
- Search uses `LIKE`, so it ignores case in MySQL but only for Latin letters in the SQLite tests.
- The Reserve and Join waitlist buttons send guests to the login page, and show logged-in users a "coming soon" message until the website uses the cart.

## Consequences

- Loans must link to a `BookCopy`. Introducing them changes `copies_available` and needs its own ADR.

## Key code

`app/Models/{Book,BookCopy,Author,Genre}.php`, `app/Enums/{BookFormat,CopyStatus}.php`, `app/Actions/ListCatalogueBooks.php`, `app/Http/Controllers/CatalogueController.php`, `app/Http/Resources/CatalogueBookResource.php`, `database/seeders/{BookSeeder,GenreSeeder}.php`
