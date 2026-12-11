# library
An onlne library allowing you to browse through available books in your local library and much more

## Local mail

Emails sent locally (registration invitations and the like) go to [Mailpit](https://mailpit.axllent.org/), a free mail catcher. Nothing leaves your machine.

1. Install it once: `winget install --id axllent.mailpit -e` (or download it from the Mailpit releases page).
2. Start it with the other dev processes: `composer run dev` adds a "mail" process when Mailpit is installed. To run it on its own, use `mailpit`.
3. Open the inbox at http://localhost:8025.

The `MAIL_*` values in `.env.example` point at Mailpit (SMTP on `127.0.0.1:1026`, the `MAIL_PORT` it listens on; 1025 is often taken on Windows). Production sets its own SMTP values in the server's `.env`.
