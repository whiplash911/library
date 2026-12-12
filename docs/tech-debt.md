# Technical debt

Known shortcuts to pay back, most urgent first. Remove an item once it's done.

## 1. Mail failures are only logged (next)

**Problem:** `SendRegistrationInvitation` reports transport errors and returns `false`. Nothing retries; staff have to notice and press "Resend".

**To do:** Queue `CompleteRegistrationNotification` with retries and back-off, and decide how staff learn about invitations that still failed.

## 2. The registration link has no web page

**Problem:** The invitation email links to `/register/complete` (`app.registration_url`), but only the API (`POST /api/v1/registration/complete`) exists. On the website the link is a 404.

**To do:** Build the public "Complete registration" page on the API action `CompleteRegistration`.

## 3. The catalogue's genre filter is hard-coded

**Problem:** The public catalogue's genre chips come from `ListCatalogueBooks::GENRES`, so genres staff add from the book form don't appear there, and their names have no Bulgarian translation.

**To do:** Read the genre filter from the `genres` table, and decide how staff name genres in both languages.

## 4. Members can't see their loans

**Problem:** Loans exist only for staff ([ADR 18](adr/0018-loans.md)). Members have no page or API endpoint for what they have out and when it's due.

**To do:** Add the member's loans to their account page and to the API, and decide whether to remind them before the return date.

## 5. A loan's return date can't be changed

**Problem:** Staff set the return date when lending. A member who wants to keep a book longer needs a new loan.

**To do:** Let staff extend an open loan's return date, and decide on a limit.
