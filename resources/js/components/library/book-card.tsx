import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useTranslation } from '@/hooks/use-translation';
import type { TranslateFn } from '@/hooks/use-translation';
import { isToday, relativeDate } from '@/lib/relative-date';
import { cn } from '@/lib/utils';
import { login } from '@/routes';
import {
    destroy as removeFromReservation,
    store as addToReservation,
} from '@/routes/reservation/books';
import type { CatalogueBook, ReservationState } from '@/types';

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
    const { auth, reservation } = usePage().props;
    const { t, locale } = useTranslation();
    const addedBadge = addedLabel(book.added_at, locale, t);
    const isAvailable = book.copies_available > 0;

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
                        : t('All copies are out')}
                </p>
            </div>
            {auth.user ? (
                reservation && (
                    <ReserveButton book={book} reservation={reservation} />
                )
            ) : (
                <Link
                    href={login()}
                    className={cn(
                        actionClassName,
                        isAvailable
                            ? 'bg-terracotta text-white hover:bg-terracotta-dark'
                            : 'bg-paper text-terracotta hover:bg-sand',
                        'flex items-center justify-center no-underline',
                    )}
                >
                    {isAvailable ? t('Reserve') : t('Not available')}
                </Link>
            )}
        </article>
    );
}

/**
 * The Reserve button for a signed-in member: adds the book to their
 * reservation, or takes it out again. Disabled, with the reason in a tooltip,
 * when the book can't be added.
 */
function ReserveButton({
    book,
    reservation,
}: {
    book: CatalogueBook;
    reservation: ReservationState;
}) {
    const { t } = useTranslation();
    const [isSending, setIsSending] = useState(false);
    const isInCart = reservation.books.some((item) => item.id === book.id);

    const options = {
        preserveScroll: true,
        onStart: () => setIsSending(true),
        onFinish: () => setIsSending(false),
        onError: (errors: Record<string, string>) => {
            const message = errors.book_id ?? Object.values(errors)[0];

            if (message) {
                toast.error(message);
            }
        },
    };

    if (isInCart) {
        return (
            <button
                type="button"
                disabled={isSending}
                onClick={() =>
                    router.delete(removeFromReservation.url(book.id), options)
                }
                aria-label={t('Remove “:title” from your reservation', {
                    title: book.title,
                })}
                className={cn(
                    actionClassName,
                    'group bg-sand text-rust hover:bg-paper disabled:cursor-wait',
                )}
            >
                <span className="group-hover:hidden">
                    {t('In your reservation ✓')}
                </span>
                <span className="hidden group-hover:inline">{t('Remove')}</span>
            </button>
        );
    }

    const blockedReason = reservation.reserved_book_ids.includes(book.id)
        ? {
              label: t('Reserved'),
              reason: t("You've already reserved this book."),
          }
        : book.copies_available === 0
          ? {
                label: t('Not available'),
                reason: t('No copy on the shelf right now.'),
            }
          : reservation.open_reservations >= reservation.max_open_reservations
            ? {
                  label: t('Reserve'),
                  reason: t(
                      "You've reached the maximum of :max open reservations.",
                      { max: reservation.max_open_reservations },
                  ),
              }
            : reservation.books.length >= reservation.max_books
              ? {
                    label: t('Reserve'),
                    reason: t('A reservation holds at most :max books.', {
                        max: reservation.max_books,
                    }),
                }
              : null;

    if (blockedReason) {
        return (
            <Tooltip>
                <TooltipTrigger asChild>
                    {/* A disabled button gets no hover or focus, so the wrapper carries the tooltip. */}
                    <span
                        tabIndex={0}
                        className="mt-auto flex rounded-[10px] focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot"
                    >
                        <button
                            type="button"
                            disabled
                            aria-describedby={`reserve-reason-${book.id}`}
                            className={cn(
                                actionClassName,
                                'mt-0 w-full cursor-not-allowed border-field-border bg-cream text-ink-muted',
                            )}
                        >
                            {blockedReason.label}
                        </button>
                        <span
                            id={`reserve-reason-${book.id}`}
                            className="sr-only"
                        >
                            {blockedReason.reason}
                        </span>
                    </span>
                </TooltipTrigger>
                <TooltipContent className="bg-rust px-3 py-2 text-sm text-cream [&>svg]:bg-rust [&>svg]:fill-rust">
                    {blockedReason.reason}
                </TooltipContent>
            </Tooltip>
        );
    }

    return (
        <button
            type="button"
            disabled={isSending}
            onClick={() =>
                router.post(
                    addToReservation.url(),
                    { book_id: book.id },
                    options,
                )
            }
            className={cn(
                actionClassName,
                'bg-terracotta text-white hover:bg-terracotta-dark disabled:cursor-wait',
            )}
        >
            {isSending ? t('Adding…') : t('Reserve')}
        </button>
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
