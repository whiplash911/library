import { Head, InfiniteScroll, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { StatusPill } from '@/components/library/status-pill';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home, profile } from '@/routes';
import { cancel } from '@/routes/profile/reservations';
import type {
    CatalogueBook,
    MemberLoan,
    MemberReservation,
    ProfileMember,
    ProfileSummary,
    ProfileTab,
} from '@/types';

type ProfileProps = {
    member: ProfileMember;
    summary: ProfileSummary;
    tab: ProfileTab;
    /** Only on the loans tab; "Show more" appends the next page. */
    loans?: { data: MemberLoan[] };
    /** Only on the reservations tab. */
    reservations?: { data: MemberReservation[] };
};

const cardClassName =
    'flex flex-col gap-4 rounded-[14px] border border-line bg-paper p-5 sm:p-6';
const showMoreClassName =
    'mt-1 h-12 cursor-pointer self-center rounded-[10px] border border-terracotta bg-transparent px-7 text-base font-semibold text-terracotta hover:bg-sand focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot disabled:cursor-wait';

export default function Profile({
    member,
    summary,
    tab,
    loans,
    reservations,
}: ProfileProps) {
    const { t, pageTitle } = useTranslation();

    return (
        <>
            <Head title={pageTitle(t('My profile'))} />

            <section className="px-8 pt-9 pb-6 sm:pt-14">
                <div className="mx-auto flex max-w-5xl flex-col gap-2">
                    <h1 className="m-0 font-serif text-[38px] leading-[1.08] font-semibold sm:text-[46px]">
                        {member.full_name ?? t('My profile')}
                    </h1>
                    <p className="m-0 text-[17px] text-ink-muted">
                        {member.card_number && (
                            <>
                                {t('Library card :number', {
                                    number: member.card_number,
                                })}
                                {' · '}
                            </>
                        )}
                        {member.email}
                    </p>
                </div>
            </section>

            <main className="mx-auto flex max-w-5xl flex-col gap-6 px-8 pb-14">
                {summary.overdue_loans > 0 && (
                    <div
                        role="alert"
                        className="rounded-[14px] border border-error-border bg-error-bg px-5 py-4 text-[16px] text-error-text"
                    >
                        <strong className="font-semibold">
                            {summary.overdue_loans === 1
                                ? t('You have 1 overdue loan.')
                                : t('You have :count overdue loans.', {
                                      count: summary.overdue_loans,
                                  })}
                        </strong>{' '}
                        {t('Please return the books to the library.')}
                    </div>
                )}

                <nav
                    aria-label={t('My library')}
                    className="flex flex-wrap gap-2 border-b border-line pb-4"
                >
                    <TabLink tab="loans" current={tab}>
                        {t('Loans')}
                        <Count>{summary.open_loans}</Count>
                    </TabLink>
                    <TabLink tab="reservations" current={tab}>
                        {t('Reservations')}
                        <Count>{summary.active_reservations}</Count>
                    </TabLink>
                </nav>

                {tab === 'loans' && loans && <LoansList loans={loans} />}
                {tab === 'reservations' && reservations && (
                    <ReservationsList reservations={reservations} />
                )}
            </main>
        </>
    );
}

function TabLink({
    tab,
    current,
    children,
}: {
    tab: ProfileTab;
    current: ProfileTab;
    children: ReactNode;
}) {
    const isCurrent = tab === current;

    return (
        <Link
            href={profile({
                query: { tab: tab === 'loans' ? undefined : tab },
            })}
            preserveScroll
            aria-current={isCurrent ? 'page' : undefined}
            className={cn(
                'flex min-h-11 items-center gap-2 rounded-full border px-[18px] text-[16px] font-semibold no-underline focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot',
                isCurrent
                    ? 'border-rust bg-rust text-cream hover:text-cream'
                    : 'border-field-border bg-paper text-ink hover:border-terracotta hover:text-ink',
            )}
        >
            {children}
        </Link>
    );
}

function Count({ children }: { children: ReactNode }) {
    return (
        <span className="rounded-full bg-honey px-2 text-sm leading-6 font-bold text-ink">
            {children}
        </span>
    );
}

function LoansList({ loans }: { loans: { data: MemberLoan[] } }) {
    const { t } = useTranslation();

    if (loans.data.length === 0) {
        return (
            <EmptyState
                title={t('You have no loans yet')}
                text={t(
                    'Books you borrow from the library will appear here, with their return dates.',
                )}
            />
        );
    }

    return (
        <InfiniteScroll
            data="loans"
            manual
            onlyNext
            preserveUrl
            className="flex flex-col gap-5"
            next={({ fetch, loading, hasMore }) =>
                hasMore && (
                    <button
                        type="button"
                        onClick={fetch}
                        disabled={loading}
                        className={showMoreClassName}
                    >
                        {loading ? t('Loading…') : t('Show more loans')}
                    </button>
                )
            }
        >
            <div className="flex flex-col gap-5">
                {loans.data.map((loan) => (
                    <LoanCard key={loan.id} loan={loan} />
                ))}
            </div>
        </InfiniteScroll>
    );
}

function LoanCard({ loan }: { loan: MemberLoan }) {
    const { t, locale } = useTranslation();
    const { formatDate, formatDay } = useDateFormats();
    const daysLate = loan.status === 'overdue' ? daysSince(loan.due_on) : 0;

    return (
        <article
            aria-labelledby={`loan-${loan.id}`}
            className={cn(
                cardClassName,
                loan.status === 'overdue' && 'border-error-border',
            )}
        >
            <header className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2
                        id={`loan-${loan.id}`}
                        className="m-0 font-serif text-[22px] font-semibold"
                    >
                        {t('Loan #:id', { id: loan.id })}
                    </h2>
                    <p className="mt-1 mb-0 text-[15px] text-ink-muted">
                        {t('Borrowed on :date', {
                            date: formatDate(loan.loaned_at),
                        })}
                        {loan.reservation_id !== null && (
                            <>
                                {' · '}
                                {t('from reservation #:id', {
                                    id: loan.reservation_id,
                                })}
                            </>
                        )}
                    </p>
                </div>
                <StatusPill status={loan.status} />
            </header>

            {loan.status === 'returned' ? (
                <p className="m-0 text-[16px] text-ink">
                    {t('All books returned on :date', {
                        date: formatDate(loan.returned_at),
                    })}
                </p>
            ) : (
                <p
                    className={cn(
                        'm-0 text-[17px] font-semibold',
                        loan.status === 'overdue'
                            ? 'text-error-text'
                            : 'text-ink',
                    )}
                >
                    {t('Return by :date', { date: formatDay(loan.due_on) })}
                    {daysLate > 0 && (
                        <span className="font-normal">
                            {' · '}
                            {daysLate === 1
                                ? t('1 day late')
                                : t(':count days late', {
                                      count: new Intl.NumberFormat(
                                          locale,
                                      ).format(daysLate),
                                  })}
                        </span>
                    )}
                </p>
            )}

            <ul className="m-0 flex list-none flex-col divide-y divide-line p-0">
                {loan.items.map((item) => (
                    <BookRow key={item.id} book={item.book}>
                        {item.status === 'returned' ? (
                            <span className="text-[15px] text-moss">
                                {t('Returned on :date', {
                                    date: formatDate(item.returned_at),
                                })}
                            </span>
                        ) : (
                            <StatusPill status={item.status} />
                        )}
                    </BookRow>
                ))}
            </ul>
        </article>
    );
}

function ReservationsList({
    reservations,
}: {
    reservations: { data: MemberReservation[] };
}) {
    const { t } = useTranslation();
    const [cancelling, setCancelling] = useState<MemberReservation | null>(
        null,
    );
    // Kept after the dialog closes, so its text doesn't change while it fades out.
    const [isDialogOpen, setIsDialogOpen] = useState(false);
    const [isCancelling, setIsCancelling] = useState(false);

    if (reservations.data.length === 0) {
        return (
            <EmptyState
                title={t('You have no reservations yet')}
                text={t(
                    'Reserve books in the catalogue and pick them up at the front desk.',
                )}
            />
        );
    }

    const confirmCancel = () => {
        if (!cancelling) {
            return;
        }

        router.delete(cancel.url(cancelling.id), {
            preserveScroll: true,
            onStart: () => setIsCancelling(true),
            onFinish: () => {
                setIsCancelling(false);
                setIsDialogOpen(false);
            },
        });
    };

    return (
        <>
            <InfiniteScroll
                data="reservations"
                manual
                onlyNext
                preserveUrl
                className="flex flex-col gap-5"
                next={({ fetch, loading, hasMore }) =>
                    hasMore && (
                        <button
                            type="button"
                            onClick={fetch}
                            disabled={loading}
                            className={showMoreClassName}
                        >
                            {loading
                                ? t('Loading…')
                                : t('Show more reservations')}
                        </button>
                    )
                }
            >
                <div className="flex flex-col gap-5">
                    {reservations.data.map((reservation) => (
                        <ReservationCard
                            key={reservation.id}
                            reservation={reservation}
                            onCancel={() => {
                                setCancelling(reservation);
                                setIsDialogOpen(true);
                            }}
                        />
                    ))}
                </div>
            </InfiniteScroll>

            <Dialog open={isDialogOpen} onOpenChange={setIsDialogOpen}>
                <DialogContent className="border-line bg-paper font-sans text-ink">
                    <DialogHeader>
                        <DialogTitle className="font-serif text-[22px] font-semibold">
                            {t('Cancel reservation #:id?', {
                                id: cancelling?.id ?? '',
                            })}
                        </DialogTitle>
                        <DialogDescription className="text-[16px] text-ink-muted">
                            {t(
                                'The books go back to the shelf for other readers. You can reserve them again later.',
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <button
                                type="button"
                                className="min-h-11 cursor-pointer rounded-[10px] border border-field-border bg-paper px-5 text-[15px] font-semibold text-ink hover:bg-sand"
                            >
                                {t('Keep it')}
                            </button>
                        </DialogClose>
                        <button
                            type="button"
                            onClick={confirmCancel}
                            disabled={isCancelling}
                            className="min-h-11 cursor-pointer rounded-[10px] border-0 bg-terracotta px-5 text-[15px] font-semibold text-white hover:bg-terracotta-dark disabled:cursor-wait"
                        >
                            {isCancelling
                                ? t('Cancelling…')
                                : t('Cancel reservation')}
                        </button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function ReservationCard({
    reservation,
    onCancel,
}: {
    reservation: MemberReservation;
    onCancel: () => void;
}) {
    const { t } = useTranslation();
    const { formatDate } = useDateFormats();

    return (
        <article
            aria-labelledby={`reservation-${reservation.id}`}
            className={cn(
                cardClassName,
                reservation.status === 'ready' && 'border-honey',
            )}
        >
            <header className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2
                        id={`reservation-${reservation.id}`}
                        className="m-0 font-serif text-[22px] font-semibold"
                    >
                        {t('Reservation #:id', { id: reservation.id })}
                    </h2>
                    <p className="mt-1 mb-0 text-[15px] text-ink-muted">
                        {t('Reserved on :date', {
                            date: formatDate(reservation.reserved_at),
                        })}
                    </p>
                </div>
                <StatusPill status={reservation.status} />
            </header>

            {reservation.status === 'pending' && (
                <p className="m-0 text-[16px] text-ink">
                    {t(
                        'The library is setting the books aside. You can cancel until they are ready.',
                    )}
                </p>
            )}
            {reservation.status === 'ready' && (
                <p className="m-0 text-[16px] text-ink">
                    <strong className="font-semibold">
                        {t('Pick up at the front desk by :date', {
                            date: formatDate(reservation.pickup_by),
                        })}
                    </strong>
                    <br />

                    {t(
                        'The books are set aside for you. To cancel, please contact the library.',
                    )}
                </p>
            )}
            {reservation.status === 'completed' && (
                <p className="m-0 text-[16px] text-ink-muted">
                    {t('Picked up on :date', {
                        date: formatDate(reservation.completed_at),
                    })}
                </p>
            )}
            {reservation.status === 'cancelled' && (
                <p className="m-0 text-[16px] text-ink-muted">
                    {t('Cancelled on :date', {
                        date: formatDate(reservation.cancelled_at),
                    })}
                </p>
            )}

            <ul className="m-0 flex list-none flex-col divide-y divide-line p-0">
                {reservation.books.map((book) => (
                    <BookRow key={book.id} book={book} />
                ))}
            </ul>

            {reservation.status === 'pending' && (
                <button
                    type="button"
                    onClick={onCancel}
                    className="min-h-11 cursor-pointer self-start rounded-[10px] border border-terracotta bg-transparent px-5 text-[15px] font-semibold text-terracotta hover:bg-sand focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot"
                >
                    {t('Cancel reservation')}
                </button>
            )}
        </article>
    );
}

function BookRow({
    book,
    children,
}: {
    book: CatalogueBook;
    children?: ReactNode;
}) {
    return (
        <li className="flex items-center gap-4 py-3 first:pt-0 last:pb-0">
            {book.cover_url ? (
                <img
                    src={book.cover_url}
                    alt=""
                    loading="lazy"
                    className="h-[60px] w-10 shrink-0 rounded-[3px_6px_6px_3px] object-cover"
                />
            ) : (
                <span
                    aria-hidden="true"
                    className="h-[60px] w-10 shrink-0 rounded-[3px_6px_6px_3px] bg-sand shadow-[inset_4px_0_0_rgba(0,0,0,0.12)]"
                />
            )}
            <div className="min-w-0 flex-1">
                <p className="m-0 text-[17px] leading-[1.25] font-semibold">
                    {book.title}
                </p>
                <p className="mt-0.5 mb-0 text-[15px] text-ink-muted">
                    {book.author}
                </p>
            </div>
            {children && <div className="shrink-0">{children}</div>}
        </li>
    );
}

function EmptyState({ title, text }: { title: string; text: string }) {
    const { t } = useTranslation();

    return (
        <div className="rounded-[14px] border border-dashed border-field-border bg-paper p-10 text-center">
            <p className="m-0 mb-2 font-serif text-[22px] font-semibold">
                {title}
            </p>
            <p className="m-0 mb-4 text-[15px] text-ink-muted">{text}</p>
            <Link
                href={home()}
                className="font-semibold text-terracotta underline-offset-4 hover:text-terracotta-dark"
            >
                {t('Browse the catalogue')}
            </Link>
        </div>
    );
}

function useDateFormats() {
    const { locale } = useTranslation();

    return {
        formatDate: (value: string | null) =>
            value
                ? new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(
                      new Date(value),
                  )
                : '—',
        // A `Y-m-d` day, shown as a calendar date whatever the browser's timezone.
        formatDay: (value: string) =>
            new Intl.DateTimeFormat(locale, {
                dateStyle: 'long',
                timeZone: 'UTC',
            }).format(new Date(`${value}T00:00:00Z`)),
    };
}

/** Whole days from a `Y-m-d` day to today. */
function daysSince(day: string): number {
    const [year, month, date] = day.split('-').map(Number);
    const due = new Date(year, month - 1, date);
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    return Math.max(
        0,
        Math.round((today.getTime() - due.getTime()) / 86_400_000),
    );
}
