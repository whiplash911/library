import { Form, Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { AdminCard } from '@/components/admin/admin-card';
import {
    adminButtonClassNames,
    adminFieldClassName,
} from '@/components/admin/admin-button-styles';
import { AdminConfirmDialog } from '@/components/admin/admin-confirm-dialog';
import {
    AdminList,
    AdminListItem,
    AdminListText,
} from '@/components/admin/admin-list';
import { ReservationStatusPill } from '@/components/admin/reservation-status-pill';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { show as showLoan } from '@/routes/admin/loans';
import { index, show } from '@/routes/admin/reservations';
import { destroy, store } from '@/routes/admin/reservations/books';
import { update } from '@/routes/admin/reservations/status';
import type {
    AdminReservationDetail,
    CatalogueBook,
    ReservationStatusOption,
} from '@/types';

type ReservationProps = {
    reservation: AdminReservationDetail;
    /** Where staff can move the reservation next. */
    nextStatuses: ReservationStatusOption[];
    /** The "Add a book" search text, and its matches once searched. */
    bookSearch: string;
    bookResults: CatalogueBook[];
};

const spineColours = ['#5C2E1A', '#8FA876', '#E9B44C', '#A4471F', '#C8643A'];

export default function Reservation({
    reservation,
    nextStatuses,
    bookSearch,
    bookResults,
}: ReservationProps) {
    const { t, locale, pageTitle } = useTranslation();
    const [bookToRemove, setBookToRemove] = useState<CatalogueBook | null>(
        null,
    );
    const [isCancelling, setIsCancelling] = useState(false);
    const canCancel = nextStatuses.some(
        (status) => status.value === 'cancelled',
    );

    const formatDate = (value: string | null) =>
        value
            ? new Intl.DateTimeFormat(locale, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(new Date(value))
            : null;
    const copiesLabel = (count: number) =>
        count === 1 ? t('1 copy') : t(':count copies', { count });
    const isLastBook = reservation.books.length === 1;

    const timeline = [
        { label: t('Placed'), value: formatDate(reservation.reserved_at) },
        { label: t('Ready'), value: formatDate(reservation.ready_at) },
        { label: t('Pick up by'), value: formatDate(reservation.pickup_by) },
        { label: t('Completed'), value: formatDate(reservation.completed_at) },
        { label: t('Cancelled'), value: formatDate(reservation.cancelled_at) },
    ].filter((entry) => entry.value !== null);

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-6 px-8 pt-7 pb-12">
            <Head
                title={pageTitle(t('Reservation #:id', { id: reservation.id }))}
            />

            <div className="flex flex-col gap-3">
                <Link href={index()} className={adminButtonClassNames.link}>
                    ← {t('All reservations')}
                </Link>
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="m-0 text-[28px] font-semibold">
                        {t('Reservation #:id', { id: reservation.id })}
                    </h1>
                    <ReservationStatusPill
                        status={reservation.status}
                        className="px-3 py-1 text-[13px]"
                    />
                </div>
                <p className="m-0 text-admin-text-muted">
                    {t('Placed :date by :member', {
                        date: formatDate(reservation.reserved_at) ?? '',
                        member:
                            reservation.member.full_name ??
                            reservation.member.email,
                    })}
                </p>
                {reservation.loan_id && (
                    <Link
                        href={showLoan(reservation.loan_id)}
                        className={adminButtonClassNames.link}
                    >
                        {t('Lent as loan #:id →', { id: reservation.loan_id })}
                    </Link>
                )}
            </div>

            <div className="flex flex-wrap items-start gap-6">
                <div className="flex min-w-0 flex-[2_1_520px] flex-col gap-6">
                    <AdminCard
                        title={t('Books (:count)', {
                            count: reservation.books.length,
                        })}
                    >
                        <AdminList>
                            {reservation.books.map((book) => (
                                <AdminListItem key={book.id}>
                                    <span
                                        aria-hidden="true"
                                        className="h-[42px] w-[30px] shrink-0 rounded-[3px]"
                                        style={{
                                            background:
                                                spineColours[
                                                    book.id %
                                                        spineColours.length
                                                ],
                                        }}
                                    />
                                    <AdminListText
                                        primary={book.title}
                                        meta={`${book.author} · ${copiesLabel(book.copies_available)}`}
                                    />
                                    {reservation.can_change_books && (
                                        <button
                                            type="button"
                                            disabled={isLastBook}
                                            title={
                                                isLastBook
                                                    ? t(
                                                          'A reservation needs at least one book. Cancel the reservation instead.',
                                                      )
                                                    : undefined
                                            }
                                            onClick={() =>
                                                setBookToRemove(book)
                                            }
                                            className={
                                                adminButtonClassNames.link
                                            }
                                        >
                                            {t('Remove')}
                                        </button>
                                    )}
                                </AdminListItem>
                            ))}
                        </AdminList>
                        {reservation.can_change_books && isLastBook && (
                            <p className="m-0 border-t border-admin-border px-5 py-3 text-[13px] text-admin-text-muted">
                                {t(
                                    'A reservation needs at least one book. Cancel the reservation instead.',
                                )}
                            </p>
                        )}
                    </AdminCard>

                    {reservation.can_change_books && (
                        <AddBookCard
                            reservationId={reservation.id}
                            bookSearch={bookSearch}
                            bookResults={bookResults}
                            copiesLabel={copiesLabel}
                        />
                    )}
                </div>

                <div className="flex min-w-0 flex-[1_1_300px] flex-col gap-6">
                    <AdminCard title={t('Member')}>
                        <dl className="m-0 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2.5 px-5 py-4 text-sm">
                            <dt className="text-admin-text-muted">
                                {t('Name')}
                            </dt>
                            <dd className="m-0 font-medium">
                                {reservation.member.full_name ?? '—'}
                            </dd>
                            <dt className="text-admin-text-muted">
                                {t('Email')}
                            </dt>
                            <dd className="m-0 break-all">
                                {reservation.member.email}
                            </dd>
                            <dt className="text-admin-text-muted">
                                {t('Phone')}
                            </dt>
                            <dd className="m-0">
                                {reservation.member.phone ?? '—'}
                            </dd>
                            <dt className="text-admin-text-muted">
                                {t('Card number')}
                            </dt>
                            <dd className="m-0">
                                {reservation.member.card_number ?? '—'}
                            </dd>
                        </dl>
                    </AdminCard>

                    <AdminCard title={t('Status')}>
                        <div className="flex flex-col gap-4 px-5 py-4">
                            <dl className="m-0 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2.5 text-sm">
                                {timeline.map((entry) => (
                                    <div key={entry.label} className="contents">
                                        <dt className="text-admin-text-muted">
                                            {entry.label}
                                        </dt>
                                        <dd className="m-0">{entry.value}</dd>
                                    </div>
                                ))}
                            </dl>

                            {nextStatuses.length === 0 ? (
                                <p className="m-0 text-sm text-admin-text-muted">
                                    {t(
                                        'This reservation is closed and can no longer be changed.',
                                    )}
                                </p>
                            ) : (
                                <Form
                                    {...update.form(reservation.id)}
                                    options={{ preserveScroll: true }}
                                    className="flex flex-col gap-2.5"
                                >
                                    {({ errors, processing }) => (
                                        <>
                                            {nextStatuses
                                                .filter(
                                                    (status) =>
                                                        status.value !==
                                                        'cancelled',
                                                )
                                                .map((status) => (
                                                    <button
                                                        key={status.value}
                                                        type="submit"
                                                        name="status"
                                                        value={status.value}
                                                        disabled={processing}
                                                        className={
                                                            status.value ===
                                                            'ready'
                                                                ? adminButtonClassNames.primary
                                                                : adminButtonClassNames.secondary
                                                        }
                                                    >
                                                        {status.value ===
                                                        'ready'
                                                            ? t(
                                                                  'Mark ready for pick-up',
                                                              )
                                                            : t(
                                                                  'Mark completed',
                                                              )}
                                                    </button>
                                                ))}
                                            {errors.status && (
                                                <p
                                                    role="alert"
                                                    className="m-0 text-sm text-admin-danger"
                                                >
                                                    {errors.status}
                                                </p>
                                            )}
                                        </>
                                    )}
                                </Form>
                            )}

                            {canCancel && (
                                <button
                                    type="button"
                                    onClick={() => setIsCancelling(true)}
                                    className={adminButtonClassNames.danger}
                                >
                                    {t('Cancel reservation')}
                                </button>
                            )}
                        </div>
                    </AdminCard>
                </div>
            </div>

            <AdminConfirmDialog
                open={bookToRemove !== null}
                onOpenChange={(open) => !open && setBookToRemove(null)}
                title={t('Remove this book?')}
                description={t(
                    ':title will be taken out of the reservation. The member keeps the other books.',
                    { title: bookToRemove?.title ?? '' },
                )}
            >
                {bookToRemove && (
                    <Form
                        {...destroy.form({
                            reservation: reservation.id,
                            book: bookToRemove.id,
                        })}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setBookToRemove(null)}
                        className="flex flex-col gap-2"
                    >
                        {({ errors, processing }) => (
                            <>
                                {errors.book && (
                                    <p
                                        role="alert"
                                        className="m-0 text-sm text-admin-danger"
                                    >
                                        {errors.book}
                                    </p>
                                )}
                                <div className="flex flex-wrap justify-end gap-2">
                                    <button
                                        type="button"
                                        onClick={() => setBookToRemove(null)}
                                        className={
                                            adminButtonClassNames.secondary
                                        }
                                    >
                                        {t('Keep it')}
                                    </button>
                                    <button
                                        type="submit"
                                        disabled={processing}
                                        className={
                                            adminButtonClassNames.dangerSolid
                                        }
                                    >
                                        {t('Remove book')}
                                    </button>
                                </div>
                            </>
                        )}
                    </Form>
                )}
            </AdminConfirmDialog>

            {canCancel && (
                <AdminConfirmDialog
                    open={isCancelling}
                    onOpenChange={setIsCancelling}
                    title={t('Cancel this reservation?')}
                    description={t(
                        'The member will no longer be able to pick these books up. This can’t be undone.',
                    )}
                >
                    <Form
                        {...update.form(reservation.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => setIsCancelling(false)}
                        className="flex flex-wrap justify-end gap-2"
                    >
                        {({ errors, processing }) => (
                            <>
                                {errors.status && (
                                    <p
                                        role="alert"
                                        className="m-0 w-full text-sm text-admin-danger"
                                    >
                                        {errors.status}
                                    </p>
                                )}
                                <input
                                    type="hidden"
                                    name="status"
                                    value="cancelled"
                                />
                                <button
                                    type="button"
                                    onClick={() => setIsCancelling(false)}
                                    className={adminButtonClassNames.secondary}
                                >
                                    {t('Keep it')}
                                </button>
                                <button
                                    type="submit"
                                    disabled={processing}
                                    className={
                                        adminButtonClassNames.dangerSolid
                                    }
                                >
                                    {t('Cancel reservation')}
                                </button>
                            </>
                        )}
                    </Form>
                </AdminConfirmDialog>
            )}
        </main>
    );
}

/**
 * Search the catalogue and add a book to the reservation. Results come from a
 * partial reload of `bookResults`, so the page keeps its state.
 */
function AddBookCard({
    reservationId,
    bookSearch,
    bookResults,
    copiesLabel,
}: {
    reservationId: number;
    bookSearch: string;
    bookResults: CatalogueBook[];
    copiesLabel: (count: number) => string;
}) {
    const { t } = useTranslation();
    const [search, setSearch] = useState(bookSearch);

    // Search as staff type, once they pause.
    useEffect(() => {
        const query = search.trim();

        if (query === bookSearch) {
            return;
        }

        const timer = window.setTimeout(() => {
            router.get(
                show(reservationId),
                { book: query || undefined },
                {
                    only: ['bookSearch', 'bookResults'],
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                },
            );
        }, 300);

        return () => window.clearTimeout(timer);
    }, [search, bookSearch, reservationId]);

    return (
        <AdminCard title={t('Add a book')}>
            <div className="flex flex-col gap-3 px-5 py-4">
                <label className="flex flex-col gap-1.5 text-[13px] font-medium text-admin-text-muted">
                    {t('Search the catalogue')}
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('Title or author')}
                        className={adminFieldClassName}
                    />
                </label>

                <Form
                    {...store.form(reservationId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setSearch('')}
                >
                    {({ errors, processing }) => (
                        <>
                            {errors.book_id && (
                                <p
                                    role="alert"
                                    className="m-0 mb-3 rounded-lg bg-admin-danger-soft px-3 py-2 text-sm text-admin-danger"
                                >
                                    {errors.book_id}
                                </p>
                            )}
                            {bookSearch !== '' &&
                                (bookResults.length === 0 ? (
                                    <p className="m-0 text-sm text-admin-text-muted">
                                        {t('No books match “:search”.', {
                                            search: bookSearch,
                                        })}
                                    </p>
                                ) : (
                                    <ul className="m-0 flex list-none flex-col p-0">
                                        {bookResults.map((book) => (
                                            <li
                                                key={book.id}
                                                className="flex items-center gap-3 border-b border-admin-border py-2.5 last:border-b-0"
                                            >
                                                <AdminListText
                                                    primary={book.title}
                                                    meta={`${book.author} · ${copiesLabel(book.copies_available)}`}
                                                />
                                                <button
                                                    type="submit"
                                                    name="book_id"
                                                    value={book.id}
                                                    disabled={processing}
                                                    className={cn(
                                                        adminButtonClassNames.secondary,
                                                        'h-9',
                                                    )}
                                                >
                                                    {t('Add')}
                                                </button>
                                            </li>
                                        ))}
                                    </ul>
                                ))}
                        </>
                    )}
                </Form>
            </div>
        </AdminCard>
    );
}
