import { router, usePage } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { update } from '@/routes/locale';

/** Each language is named in its own language so visitors can always find theirs. */
const languageNames: Record<string, { short: string; long: string }> = {
    bg: { short: 'БГ', long: 'Български' },
    en: { short: 'EN', long: 'English' },
};

/** Colours per background: cream pages, the rust site header, the navy admin area. */
const toneClassNames = {
    light: {
        current: 'text-ink',
        other: 'text-terracotta hover:text-terracotta-dark',
    },
    dark: { current: 'text-cream', other: 'text-apricot hover:text-cream' },
    admin: {
        current: 'text-white',
        other: 'text-admin-accent hover:text-white',
    },
};

type LanguageSwitcherProps = {
    className?: string;
    tone?: keyof typeof toneClassNames;
};

export function LanguageSwitcher({
    className,
    tone = 'light',
}: LanguageSwitcherProps) {
    const { supportedLocales } = usePage().props;
    const { t, locale } = useTranslation();

    return (
        <nav aria-label={t('Language')} className={cn('flex gap-1', className)}>
            {supportedLocales.map((supportedLocale) => {
                const isCurrent = supportedLocale === locale;
                const name = languageNames[supportedLocale] ?? {
                    short: supportedLocale.toUpperCase(),
                    long: supportedLocale,
                };

                return (
                    <button
                        key={supportedLocale}
                        type="button"
                        lang={supportedLocale}
                        aria-label={name.long}
                        aria-current={isCurrent ? 'true' : undefined}
                        disabled={isCurrent}
                        onClick={() =>
                            router.visit(update(), {
                                data: { locale: supportedLocale },
                                preserveScroll: true,
                                onSuccess: (page) => {
                                    document.documentElement.lang =
                                        page.props.locale;
                                },
                            })
                        }
                        className={cn(
                            'min-h-11 min-w-11 rounded-lg px-3 text-[15px] font-semibold',
                            isCurrent
                                ? cn(
                                      'cursor-default',
                                      toneClassNames[tone].current,
                                  )
                                : cn(
                                      'cursor-pointer hover:underline',
                                      toneClassNames[tone].other,
                                  ),
                        )}
                    >
                        {name.short}
                    </button>
                );
            })}
        </nav>
    );
}
