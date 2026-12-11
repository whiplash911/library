import { Link, usePage } from '@inertiajs/react';
import { toast } from 'sonner';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslateFn } from '@/hooks/use-translation';
import { isToday, relativeDate } from '@/lib/relative-date';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import type { CatalogueBook } from '@/types';

/** Cover colours from the brand palette, until books have cover images. */
const coverColours = [
    { background: '#5C2E1A', color: '#FBF5EC' },
    { background: '#8FA876', color: '#3B2A20' },
    { background: '#E9B44C', color: '#3B2A20' },
    { background: '#A4471F', color: '#FBF5EC' },
    { background: '#F2E3C9', color: '#3B2A20' },
    { background: '#C8643A', color: '#FBF5EC' },
    { background: '#3F1F11', color: '#F2C38B' },
    { background: '#F2C38B', color: '#3B2A20' },
    { background: '#6E7F57', color: '#FBF5EC' },
    { background: '#D9C6AE', color: '#3B2A20' },
];

const actionClassName =
    'mt-auto min-h-11 cursor-pointer rounded-[10px] border border-terracotta text-[15px] font-semibold';

export function BookCard({ book }: { book: CatalogueBook }) {
    const { auth } = usePage().props;
    const { t, locale } = useTranslation();
    const addedBadge = addedLabel(book.added_at, locale, t);
    const isAvailable = book.copies_available > 0;
    const actionLabel = isAvailable ? t('Reserve') : t('Join waitlist');
    const actionStyle = isAvailable
        ? 'bg-terracotta text-white hover:bg-terracotta-dark'
        : 'bg-paper text-terracotta hover:bg-sand';

    return (
        <article className="flex flex-col gap-2.5">
            {book.cover_url ? (
                <div className="relative aspect-[2/3] overflow-hidden rounded-[6px_12px_12px_6px] bg-sand">
                    <img
                        src={book.cover_url}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                    />
                    {addedBadge && (
                        <AddedBadge className="absolute top-3.5 left-5">
                            {addedBadge}
                        </AddedBadge>
                    )}
                </div>
            ) : (
                <div
                    aria-hidden="true"
                    className="flex aspect-[2/3] flex-col gap-1 rounded-[6px_12px_12px_6px] py-3.5 pr-3.5 pl-5 shadow-[inset_6px_0_0_rgba(0,0,0,0.12)]"
                    style={coverColours[book.id % coverColours.length]}
                >
                    {addedBadge && <AddedBadge>{addedBadge}</AddedBadge>}
                    <span className="mt-auto font-serif text-[19px] leading-[1.15] font-semibold">
                        {book.title}
                    </span>
                    <span className="text-xs opacity-90">{book.author}</span>
                </div>
            )}
            <div>
                <h3 className="m-0 text-[17px] leading-[1.25] font-semibold">
                    {book.title}
                </h3>
                <p className="mt-[3px] mb-0 text-[15px] text-ink-muted">
                    {book.author}
                </p>
                <p
                    className={cn(
                        'mt-1.5 mb-0 flex items-center gap-[7px] text-sm font-semibold before:size-2 before:shrink-0 before:rounded-full before:bg-current',
                        isAvailable ? 'text-moss' : 'text-terracotta',
                    )}
                >
                    {isAvailable
                        ? book.copies_available === 1
                            ? t('1 copy on the shelf')
                            : t(':count copies on the shelf', {
                                  count: book.copies_available,
                              })
                        : t('On loan · join waitlist')}
                </p>
            </div>
            {auth.user ? (
                <button
                    type="button"
                    onClick={() =>
                        toast.info(t('Online reservations are coming soon.'))
                    }
                    className={cn(actionClassName, actionStyle)}
                >
                    {actionLabel}
                </button>
            ) : (
                <Link
                    href={login()}
                    className={cn(
                        actionClassName,
                        actionStyle,
                        'flex items-center justify-center no-underline',
                    )}
                >
                    {actionLabel}
                </Link>
            )}
        </article>
    );
}

/**
 * "Added today", "2 days ago", "Last week"… in the visitor's language, for
 * books added in the last month. Older books get no badge.
 */
function addedLabel(
    addedAt: string | null,
    locale: string,
    t: TranslateFn,
): string | null {
    if (addedAt === null) {
        return null;
    }

    if (isToday(addedAt)) {
        return t('Added today');
    }

    const monthAgo = new Date();
    monthAgo.setMonth(monthAgo.getMonth() - 1);

    return new Date(addedAt) >= monthAgo ? relativeDate(addedAt, locale) : null;
}

function AddedBadge({
    className,
    children,
}: {
    className?: string;
    children: string;
}) {
    return (
        <span
            className={cn(
                'self-start rounded-full bg-cream/90 px-2 py-[3px] text-[11px] font-bold tracking-[0.08em] text-rust uppercase',
                className,
            )}
        >
            {children}
        </span>
    );
}
