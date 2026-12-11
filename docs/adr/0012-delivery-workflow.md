# 12. Delivery workflow

- **Status:** Accepted
- **Date:** 2026-12-11

## Context

Work was done without a fixed process: the project skills were sometimes skipped, and nothing was under version control. The project now lives on GitHub (`whiplash911/library`) with CI.

## Decision

Every task goes through these steps:

1. **Plan.** Anything bigger than a small fix starts in plan mode. Read CLAUDE.md, the relevant ADRs and the matching skills in `.junie/skills/` first. The user approves the plan before any code changes. The plan says whether a new ADR is needed.
2. **Branch.** Create `feature/…`, `fix/…` or `chore/…` from an up-to-date `main`. Never commit to `main` directly.
3. **Build.** Follow the skills, CLAUDE.md and the ADRs. Show the result to the user; once they accept it, write its tests as in [ADR 13](0013-tests-after-acceptance-no-localisation-tests.md).
4. **Verify.**
    - Run `composer ci:check`.
    - Run API flows end to end with the `api-e2e-tester` agent.
    - Check pages in the in-app browser (after `npm run build`, with `public/hot` moved aside and restored afterwards).
    - Export the API docs when the API changed.
5. **Review.** Run the `code-reviewer` agent on the branch and fix what it finds.
6. **Document.** Update CLAUDE.md or add an ADR in the same branch when rules or decisions change.
7. **Ship.** Commit, push, and open a PR to `main` with `gh pr create`. CI runs on the PR. The user reviews and merges; Claude merges only when the user asks.

## Consequences

- Each feature is a reviewable PR with its tests and docs.
- Until CI's setup is fixed (it migrates against MySQL, which the runner doesn't have), CI fails on every PR; `composer ci:check` locally is the real gate.

## Key code

`.github/workflows/tests.yml`, `composer.json` (`ci:check`), `.claude/agents/*`
