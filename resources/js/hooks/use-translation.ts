import { usePage } from '@inertiajs/react';
import { useCallback } from 'react';

export type TranslateFn = (
    key: string,
    replacements?: Record<string, string | number>,
) => string;

/**
 * Translate frontend strings with the same keys as Laravel's `__()`: the
 * English text is the key and `lang/{locale}.json` holds the translation.
 * `:name` placeholders are replaced from `replacements`.
 *
 * `pageTitle` builds the browser tab title: "<page> · <library name>".
 */
export function useTranslation(): {
    t: TranslateFn;
    locale: string;
    pageTitle: (title: string) => string;
} {
    const { translations, locale, name } = usePage().props;

    const t = useCallback<TranslateFn>(
        (key, replacements = {}) =>
            Object.entries(replacements)
                // Longest names first, as Laravel does, so `:to` can't eat into `:total`.
                .sort(([a], [b]) => b.length - a.length)
                .reduce(
                    (text, [placeholder, value]) =>
                        text.replaceAll(`:${placeholder}`, String(value)),
                    translations[key] ?? key,
                ),
        [translations],
    );

    const pageTitle = useCallback(
        (title: string) => `${title} · ${t(name)}`,
        [t, name],
    );

    return { t, locale, pageTitle };
}
