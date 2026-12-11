# 1. Record architecture decisions

- **Status:** Accepted
- **Date:** 2026-12-11

## Context

The project's reasoning (why accounts work the way they do, why the cart is stored in the database, and so on) used to live in CLAUDE.md. That file is read at the start of every working session, so it should stay short and hold only what is needed every time. The reasoning still has to be kept somewhere it can be found.

## Decision

Architectural decisions are recorded as numbered ADRs in `docs/adr/`, one decision per file, named `NNNN-kebab-title.md`. Each has these parts:

- **Status:** Proposed, Accepted, or Superseded by NNNN.
- **Date.**
- **Context:** the problem.
- **Decision:** what we do.
- **Consequences:** what follows from it, good and bad.
- **Key code:** where it lives.

Write a new ADR when a change:

- introduces a new domain or model relationship;
- chooses between libraries or patterns;
- changes security, auth or data rules;
- sets a convention others must follow.

An accepted ADR is not rewritten when the decision changes. A new ADR supersedes it, and the old one's status points to the new one. Small corrections, such as a renamed class or a fixed typo, may be edited in place.

New ADRs are added to [the index](README.md) and referenced from CLAUDE.md when they change a hard rule.

## Consequences

- CLAUDE.md stays short; detail is one link away.
- Every feature plan should say whether it needs a new ADR.
