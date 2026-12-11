# 10. Two visual themes, new screens designed in code

- **Status:** Accepted
- **Date:** 2026-12-11

## Context

The first screens (member login, catalogue, admin login, admin overview) were built from HTML designs in `designs/`. Further designs exist for admin users and books. From now on the user does not want to supply a design before each screen is built.

## Decision

**Two themes**

- **Public and member pages use the warm theme.** Brand colours are Tailwind tokens in `resources/css/app.css`: `cream`, `paper`, `ink`, `ink-muted`, `terracotta`, `rust`, `honey`, `apricot`, `sand`, `sage` and others. Headings use `font-serif` (Fraunces, falling back to Lora for Cyrillic); body text is Source Sans 3. These pages use `LibraryLayout` (site header with the language switcher and profile menu, plus a footer with the `LIBRARY_*` contact details) unless they live under `auth/`.
- **Admin pages use the cool theme.** Colours are the `admin-*` tokens (navy sidebar, steel-blue primary) and the font is `font-admin` (IBM Plex Sans). Pages under `admin/` use `AdminLayout` (sidebar and top bar). Admin sections that aren't built yet call `useComingSoon()`.
- Always use the tokens, never hard-coded hex values.

**New screens are designed in code**

- When a feature needs a screen with no design, it is designed straight in React and Tailwind, following the existing designs in `designs/` as the style guide: layout, spacing, components, tone.
- The user reviews the result in the browser.
- Where a design already exists in `designs/`, build that screen from it.
- shadcn components in `resources/js/components/ui` are reused before writing new UI.

## Consequences

- Visual consistency depends on reusing the layouts, tokens and existing components. A new pattern should be built as a shared component.
- The `designs/` folder is reference material and stays out of Git.

## Key code

`resources/css/app.css`, `resources/js/layouts/{library-layout,admin-layout}.tsx`, `resources/js/components/{library,admin,ui}/*`, `designs/` (local only)
