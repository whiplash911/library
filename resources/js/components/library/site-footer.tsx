import { usePage } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';

export function SiteFooter() {
    const { name, library } = usePage().props;
    const { t } = useTranslation();
    const details = [
        library.address,
        library.openingHours
            ? t('Open :hours', { hours: library.openingHours })
            : null,
        library.phone,
    ].filter(Boolean);

    return (
        <footer className="bg-rust-deep px-8 py-7 text-sand">
            <div className="mx-auto flex max-w-7xl flex-wrap justify-between gap-3 text-[15px]">
                <span className="font-serif font-semibold text-cream">
                    {t(name)}
                </span>
                {details.length > 0 && <span>{details.join(' · ')}</span>}
            </div>
        </footer>
    );
}
