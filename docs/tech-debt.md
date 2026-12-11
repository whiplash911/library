# Technical debt

Known shortcuts to pay back, most urgent first. Remove an item once it's done.

## 1. Registration emails can't be delivered locally (next)

**Problem:** The local `.env` sends mail over SMTP to `127.0.0.1:2525`, but no mail catcher listens there. Every registration or resend email fails. Since [ADR 15](adr/0015-registration-survives-a-failed-invitation-email.md), the user is still saved as pending and staff see an error, but nobody can check the email or follow its link.

**To do:**

- Start Herd's mail catcher (or set `MAIL_MAILER=log` as a fallback) and document it in the README setup steps.
- Register a member and check the invitation email arrives, its link works, and a resend replaces the old link.

## 2. Mail failures are only logged

**Problem:** `SendRegistrationInvitation` reports transport errors and returns `false`. Nothing retries; staff have to notice and press "Resend".

**To do:** Queue `CompleteRegistrationNotification` with retries and back-off, and decide how staff learn about invitations that still failed.

## 3. The registration link has no web page

**Problem:** The invitation email links to `/register/complete` (`app.registration_url`), but only the API (`POST /api/v1/registration/complete`) exists. On the website the link is a 404.

**To do:** Build the public "Complete registration" page on the API action `CompleteRegistration`.
