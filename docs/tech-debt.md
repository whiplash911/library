# Technical debt

Known shortcuts to pay back, most urgent first. Remove an item once it's done.

## 1. Mail failures are only logged (next)

**Problem:** `SendRegistrationInvitation` reports transport errors and returns `false`. Nothing retries; staff have to notice and press "Resend".

**To do:** Queue `CompleteRegistrationNotification` with retries and back-off, and decide how staff learn about invitations that still failed.

## 2. The registration link has no web page

**Problem:** The invitation email links to `/register/complete` (`app.registration_url`), but only the API (`POST /api/v1/registration/complete`) exists. On the website the link is a 404.

**To do:** Build the public "Complete registration" page on the API action `CompleteRegistration`.
