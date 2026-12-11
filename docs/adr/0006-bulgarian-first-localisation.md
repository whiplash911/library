# 6. Bulgarian-first localisation with English keys

- **Status:** Accepted
- **Date:** 2026-12-10

## Context

The library is Bulgarian, but the app should work in other languages too, starting with English. The website and the API both return user-facing text: pages, mail and validation messages.

## Decision

- **Languages:** `config('app.supported_locales')` is `['bg', 'en']`. The first one is the default.
- **Translation keys:** every user-facing string goes through `__()` in PHP or `t()` from `useTranslation()` in React, with the **English text as the key**.
- **Where Bulgarian goes:**
    - `lang/bg.json` for UI text, mail and custom messages;
    - `lang/bg/*.php` for validation and auth messages. Field names go in `validation.attributes`.
- **How the language is chosen** (the `SetLocale` middleware):
    - the website uses the language picked with `<LanguageSwitcher>` (`PUT /locale`, stored in the session);
    - the API uses the `Accept-Language` header;
    - anything else falls back to Bulgarian.
- **Page titles** use `pageTitle(t('…'))` in `<Head title>`.

## Consequences

- A new string with no Bulgarian entry shows in English. Missing keys are a review item.
- Tests run in `bg` (`APP_LOCALE=bg` in `phpunit.xml`) and assert Bulgarian messages. Laravel's test client sends `Accept-Language: en` by default, so API tests get English unless they send `Accept-Language: bg`.

## Key code

`config/app.php`, `app/Http/Middleware/SetLocale.php`, `app/Http/Controllers/LocaleController.php`, `resources/js/hooks/use-translation.ts`, `lang/bg.json`, `lang/bg/*.php`
