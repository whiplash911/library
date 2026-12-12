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

## 4. Members aren't reminded about return dates

**Problem:** Members see their loans and return dates on their profile and through the API ([ADR 19](adr/0019-member-profile.md)), but nothing reminds them before a book is due or once it is overdue.

**To do:** Decide whether and when to send a reminder (email or app notification), and build it.

## 5. A loan's return date can't be changed

**Problem:** Staff set the return date when lending. A member who wants to keep a book longer needs a new loan.

**To do:** Let staff extend an open loan's return date, and decide on a limit.

## 6. There's no waitlist

**Problem:** A book with no copy on the shelf can't be reserved; its button says "Not available" ([ADR 20](adr/0020-reservation-checkout-on-the-website.md)). Members can't ask to be told when a copy comes back.

**To do:** Decide how a waitlist works (order, how long a returned copy is held, how members are told) and build it.
