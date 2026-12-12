import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home, profile } from '@/routes';
import { store as reserve } from '@/routes/reservation';
import { destroy as removeFromReservation } from '@/routes/reservation/books';

/**
 * The member's reservation cart: a header button with the number of books,
 * opening a side panel to review them and reserve them in one go.
 */
export function ReservationPanel({
    triggerClassName,
}: {
    triggerClassName: string;
}) {
    const { reservation } = usePage().props;
    const { t, locale } = useTranslation();
    const [isOpen, setIsOpen] = useState(false);
    const [isReserving, setIsReserving] = useState(false);
    const [removingId, setRemovingId] = useState<number | null>(null);
    const [problems, setProblems] = useState<string[]>([]);

    if (!reservation) {
        return null;
    }

    const count = reservation.books.length;
    const isAtReservationLimit =
        reservation.open_reservations >= reservation.max_open_reservations;

    const remove = (bookId: number) => {
        router.delete(removeFromReservation.url(bookId), {
            preserveScroll: true,
            onStart: () => setRemovingId(bookId),
            onFinish: () => setRemovingId(null),
        });
    };

    const submit = () => {
        setProblems([]);
        router.post(
            reserve.url(),
            {},
            {
                onStart: () => setIsReserving(true),
                onFinish: () => setIsReserving(false),
                onSuccess: () => setIsOpen(false),
                onError: (errors) => {
                    const message = errors.cart ?? Object.values(errors)[0];

                    if (message) {
                        setProblems(message.split('\n'));
                    } else {
                        toast.error(
                            t('Something went wrong. Please try again.'),
                        );
                    }
                },
            },
        );
    };

    return (
        <Sheet
            open={isOpen}
            onOpenChange={(open) => {
                setIsOpen(open);
                setProblems([]);
            }}
        >
            <SheetTrigger
                className={cn(triggerClassName, 'cursor-pointer pr-3.5')}
                aria-label={t('Reservation, :count books', { count })}
            >
                <BagIcon />
                {t('Reservation')}
                <span
                    aria-hidden="true"
                    className={cn(
                        'flex h-6 min-w-6 items-center justify-center rounded-full px-1.5 text-sm font-bold',
                        count > 0
                            ? 'bg-honey text-ink'
                            : 'bg-cream/20 text-cream',
                    )}
                >
                    {count}
                </span>
            </SheetTrigger>
            <SheetContent className="flex w-full flex-col gap-0 border-line bg-cream p-0 font-sans text-ink sm:max-w-md">
                <SheetHeader className="border-b border-line px-6 pt-6 pb-4">
                    <SheetTitle className="font-serif text-[26px] font-semibold text-ink">
                        {t('Your reservation')}
                    </SheetTitle>
                    <SheetDescription className="text-[15px] text-ink-muted">
                        {t(':count of :max books', {
                            count,
                            max: reservation.max_books,
                        })}
                        {reservation.expires_at && (
                            <>
                                {' · '}
                                {t('Kept until :time', {
                                    time: new Intl.DateTimeFormat(locale, {
                                        dateStyle: 'medium',
                                        timeStyle: 'short',
                                    }).format(new Date(reservation.expires_at)),
                                })}
                            </>
                        )}
                    </SheetDescription>
                </SheetHeader>

                <div className="flex-1 overflow-y-auto px-6 py-4">
                    {count === 0 ? (
                        <div className="rounded-[14px] border border-dashed border-field-border bg-paper p-8 text-center">
                            <p className="m-0 mb-2 font-serif text-[20px] font-semibold">
                                {t('No books yet')}
                            </p>
                            <p className="m-0 mb-3 text-[15px] text-ink-muted">
                                {t(
                                    'Press Reserve on a book in the catalogue to add it here.',
                                )}
                            </p>
                            <Link
                                href={home()}
                                onClick={() => setIsOpen(false)}
                                className="font-semibold text-terracotta underline-offset-4 hover:text-terracotta-dark"
                            >
                                {t('Browse the catalogue')}
                            </Link>
                        </div>
                    ) : (
                        <ul className="m-0 flex list-none flex-col divide-y divide-line p-0">
                            {reservation.books.map((book) => (
                                <li
                                    key={book.id}
                                    className="flex items-center gap-4 py-3"
                                >
                                    {book.cover_url ? (
                                        <img
                                            src={book.cover_url}
                                            alt=""
                                            className="h-[60px] w-10 shrink-0 rounded-[3px_6px_6px_3px] object-cover"
                                        />
                                    ) : (
                                        <span
                                            aria-hidden="true"
                                            className="h-[60px] w-10 shrink-0 rounded-[3px_6px_6px_3px] bg-sand shadow-[inset_4px_0_0_rgba(0,0,0,0.12)]"
                                        />
                                    )}
                                    <div className="min-w-0 flex-1">
                                        <p className="m-0 text-[16px] leading-[1.25] font-semibold">
                                            {book.title}
                                        </p>
                                        <p className="mt-0.5 mb-0 text-sm text-ink-muted">
                                            {book.author}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => remove(book.id)}
                                        disabled={removingId === book.id}
                                        aria-label={t(
                                            'Remove “:title” from your reservation',
                                            {
                                                title: book.title,
                                            },
                                        )}
                                        className="min-h-11 shrink-0 cursor-pointer rounded-[10px] border border-transparent bg-transparent px-3 text-sm font-semibold text-terracotta hover:border-field-border hover:bg-paper disabled:cursor-wait"
                                    >
                                        {t('Remove')}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>

                <div className="flex flex-col gap-3 border-t border-line bg-paper px-6 py-5">
                    {isAtReservationLimit && (
                        <p className="m-0 rounded-[10px] border border-error-border bg-error-bg px-4 py-3 text-[15px] text-error-text">
                            {t(
                                "You've reached the maximum of :max open reservations.",
                                { max: reservation.max_open_reservations },
                            )}{' '}
                            <Link
                                href={profile({
                                    query: { tab: 'reservations' },
                                })}
                                onClick={() => setIsOpen(false)}
                                className="font-semibold text-error-text underline"
                            >
                                {t('See your reservations')}
                            </Link>
                        </p>
                    )}
                    {problems.length > 0 && (
                        <ul
                            role="alert"
                            className="m-0 flex list-disc flex-col gap-1 rounded-[10px] border border-error-border bg-error-bg py-3 pr-4 pl-8 text-[15px] text-error-text"
                        >
                            {problems.map((problem) => (
                                <li key={problem}>{problem}</li>
                            ))}
                        </ul>
                    )}
                    <button
                        type="button"
                        onClick={submit}
                        disabled={
                            count === 0 || isAtReservationLimit || isReserving
                        }
                        className="h-12 cursor-pointer rounded-[10px] border-0 bg-terracotta px-6 text-base font-semibold text-white hover:bg-terracotta-dark focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot disabled:cursor-not-allowed disabled:bg-field-border disabled:text-ink-muted"
                    >
                        {isReserving
                            ? t('Reserving…')
                            : count === 0
                              ? t('Reserve books')
                              : count === 1
                                ? t('Reserve 1 book')
                                : t('Reserve :count books', { count })}
                    </button>
                    <p className="m-0 text-center text-sm text-ink-muted">
                        {t(
                            'Pick the books up at the front desk once the library has set them aside.',
                        )}
                    </p>
                </div>
            </SheetContent>
        </Sheet>
    );
}

function BagIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="2"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M4 19.5V5a2 2 0 0 1 2-2h12v16H6a2 2 0 0 0-2 2" />
            <path d="M18 17v4H6a2 2 0 0 1 0-4" />
        </svg>
    );
}
