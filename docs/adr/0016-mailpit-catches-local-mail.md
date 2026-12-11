# 16. Mailpit catches local mail

- **Status:** Accepted
- **Date:** 2026-12-11

## Context

Registration invitations ([ADR 15](0015-registration-survives-a-failed-invitation-email.md)) must be checked end to end locally: the email arrives, and its link works. Herd's built-in mail catcher needs Herd Pro, which the project doesn't use. Docker isn't installed. `MAIL_MAILER=log` writes emails to the log, but there's no inbox to read them in or click their links.

## Decision

- Developers install **Mailpit**, a free, open-source, single-binary mail catcher (`winget install --id axllent.mailpit -e`). It's a tool on the machine, not a Composer or npm dependency.
- Local `.env` sends SMTP to Mailpit on `127.0.0.1:1026` (`MAIL_PORT`; Mailpit's default 1025 is often taken on Windows), as `.env.example` shows. The dev process starts Mailpit on that port, listening on localhost only. Its inbox is http://localhost:8025, and its API (`/api/v1/messages`) lets checks read the emails.
- `AppServiceProvider` registers `mailpit` as a `php artisan dev` process (`DevCommands::register`) when the app is local and Mailpit is on the `PATH`. `composer run dev` starts it next to Vite; without Mailpit nothing changes.
- Production is untouched: mail is configured only through `MAIL_*` env values, which the server sets to its real SMTP provider.

## Consequences

- Each developer installs Mailpit once. If it isn't running, emails fail as before, and ADR 15 still keeps the account.
- Agents and testers check emails through Mailpit's API instead of Herd's `mail` tool.
