# Technical debt

Known shortcuts to pay back, most urgent first. Remove an item once it's done.

## 1. Mail failures are only logged (next)

**Problem:** `SendRegistrationInvitation` reports transport errors and returns `false`. Nothing retries; staff have to notice and press "Resend".

**To do:** Queue `CompleteRegistrationNotification` with retries and back-off, and decide how staff learn about invitations that still failed.

## 2. The registration link has no web page

**Problem:** The invitation email links to `/register/complete` (`app.registration_url`), but only the API (`POST /api/v1/registration/complete`) exists. On the website the link is a 404.

**To do:** Build the public "Complete registration" page on the API action `CompleteRegistration`.

## 3. A copy's borrower and loan link are placeholders

**Problem:** Loans aren't built, so an on-loan copy on the book edit page shows a made-up borrower (`PLACEHOLDER_BORROWER` in `resources/js/components/admin/book-copies.tsx`) and a "View loan" link to `#`. `BookCopyResource` returns `borrower` and `loan_url` as null. Copies can't be returned to the shelf either ([ADR 17](adr/0017-staff-manage-the-catalogue-books-have-no-format.md)).

**To do:** With loans, link each on-loan copy to its loan, fill `borrower` and `loan_url`, drop the placeholder, and handle returns.

## 4. The catalogue's genre filter is hard-coded

**Problem:** The public catalogue's genre chips come from `ListCatalogueBooks::GENRES`, so genres staff add from the book form don't appear there, and their names have no Bulgarian translation.

**To do:** Read the genre filter from the `genres` table, and decide how staff name genres in both languages.
