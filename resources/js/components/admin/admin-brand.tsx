import { usePage } from '@inertiajs/react';
import { BookIcon } from '@/components/library/book-icon';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';

/** Library name with the "Administration" subtitle, on the navy background. */
export function AdminBrand({
    size = 'regular',
}: {
    size?: 'regular' | 'large';
}) {
    const { name } = usePage().props;
    const { t } = useTranslation();

    return (
        <div className="flex items-center gap-3">
            <BookIcon size={size === 'large' ? 34 : 28} colour="#7DB3F0" />
            <div>
                <span
                    className={cn(
                        'block font-bold text-white',
                        size === 'large' ? 'text-lg' : 'text-base',
                    )}
                >
                    {t(name)}
                </span>
                <span className="block text-xs tracking-[0.06em] text-admin-sidebar-muted uppercase">
                    {t('Administration')}
                </span>
            </div>
        </div>
    );
}
