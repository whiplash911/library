# 17. Staff manage the catalogue; books have no format

- **Status:** Accepted
- **Date:** 2026-12-12

## Context

Staff need to list, add and change books in the admin panel, following the books and add book designs (`designs/admin/books`). The library lends only physical books, so large-print and audiobook formats were noise. Copies carried a barcode and a shelf mark that nothing used. Their statuses (circulating, in repair, lost, withdrawn) didn't say whether a copy was on the shelf or out on loan.

## Decision

**Books**

- A `Book` has no format: every book is physical. The `format` column, `BookFormat` and the catalogue's format filter are gone.
- Languages are `bg`, `en` and `other`.

**Copies**

- A `BookCopy` has only a status and an acquired date; there's no barcode or shelf mark.
- `CopyStatus` is:
    - `free`: on the shelf, can be lent;
    - `circulating`: on loan;
    - `lost`: kept for the records, never counted.
- `Book::availableCopies()` (free) drives availability: the catalogue, reserving and the cart. `Book::countedCopies()` (not lost) is the number of copies the library holds.
- Staff see "X of Y available": free copies out of counted copies.

**Admin books** (`/administration/books`, `Admin\BookController`)

- **List:** `ListAdminBooks`, newest first, 10 a page. It searches the title, an author's name or the ISBN (hyphens and spaces ignored). There are no filter tabs and no export.
- **Add** (`books.create`) and **View** (`books.edit`) share one form page, `admin/books/form`. View opens the form filled in, to change the details, with the book's copies under it.
- `SaveBook` adds or changes a book in a transaction. `SaveBookRequest` validates both, for the website and the API. Only adding takes a `quantity`; that many free copies are created.
- **Authors** are searched on the server: `SearchAuthors`, through `admin.authors.index` and `useHttp`, because there are too many to send with the page. **Genres** are all sent with the page.
- Staff can add a new author or genre by typing its name. A genre's slug comes from `Str::slug`.
- **Covers** are uploaded to the `public` disk under `covers/`. `cover_image` stores `storage/covers/…`, so it stays a path under `public/` and `Book::coverUrl` works unchanged. A replaced or removed upload is deleted. `composer run setup` runs `storage:link`.
- **Copies** (`books.copies.store`, `books.copies.lost`): the edit page lists every copy (`ListBookCopies`: free first, then on loan, then lost; newest first within each), with its status and date added. Staff add one free copy at a time (`AddBookCopy`) and mark a free or on-loan copy lost (`MarkCopyLost`), each saved straight away. Copies are never deleted, so they stay for the records. Until loans exist, an on-loan copy shows a placeholder borrower and a "View loan" link to `#`; `BookCopyResource` returns `borrower` and `loan_url` as null.
- **API** (ADR 2): `GET` and `POST /api/v1/admin/books`, `GET` and `PUT /api/v1/admin/books/{book}`, `GET` and `POST /api/v1/admin/books/{book}/copies`, `PUT /api/v1/admin/books/{book}/copies/{copy}/lost`, and `GET /api/v1/admin/authors` use the same Actions, request and `BookPolicy`. To upload a cover on update, send multipart `POST` with `_method=PUT`.

## Consequences

- Copies can only be added or marked lost. Returns, setting `circulating`, and the borrower and loan link come with loans.
- Genres staff add don't appear in the public catalogue's genre filter, which is still hard-coded in `ListCatalogueBooks::GENRES`. Both are in [docs/tech-debt.md](../tech-debt.md).
- Uploaded covers aren't re-encoded; the `image` and `mimes` rules limit them to JPG, PNG and WebP.

## Key code

- `app/Actions/{ListAdminBooks,SaveBook,SearchAuthors,ListBookCopies,AddBookCopy,MarkCopyLost}.php`
- `app/Http/Requests/Admin/SaveBookRequest.php`
- `app/Http/Controllers/Admin/{BookController,BookCopyController,LostBookCopyController,AuthorController}.php`
- `app/Http/Controllers/Api/V1/Admin/{BookController,BookCopyController,LostBookCopyController,AuthorController}.php`
- `app/Http/Resources/{AdminBookResource,BookCopyResource,AuthorResource,GenreResource}.php`
- `app/Policies/BookPolicy.php`
- `resources/js/pages/admin/books/{index,form}.tsx`
- `resources/js/components/admin/{admin-combobox,book-copies,copy-status-pill}.tsx`
