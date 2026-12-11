import { Head, InfiniteScroll, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { AdminCard, AdminTableHeading } from '@/components/admin/admin-card';
import {
    adminButtonClassNames,
    adminFieldClassName,
} from '@/components/admin/admin-button-styles';
import { ReservationStatusPill } from '@/components/admin/reservation-status-pill';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { index, show } from '@/routes/admin/reservations';
import type {
    AdminReservation,
    AdminReservationFilters,
    ReservationStatusOption,
} from '@/types';

type ReservationsProps = {
    /** The pages loaded so far; "Show more" appends the next one. */
    reservations: { data: AdminReservation[] };
    /** Reservations matching the filters, across all pages. */
    total: number;
    filters: AdminReservationFilters;
    statuses: ReservationStatusOption[];
};

const labelClassName =
    'flex flex-col gap-1.5 text-[13px] font-medium text-admin-text-muted';
const cellClassName = 'border-b border-admin-border px-5 py-3 align-middle';

export default function Reservations({
    reservations,
    total,
    filters,
    statuses,
}: ReservationsProps) {
    const { t, locale, pageTitle } = useTranslation();
    const [memberSearch, setMemberSearch] = useState(filters.member);

    const applyFilters = (changes: Partial<AdminReservationFilters>) => {
        const next = { ...filters, ...changes };

        router.get(
            index(),
            {
                member: next.member || undefined,
                status: next.status ?? undefined,
                from: next.from ?? undefined,
                to: next.to ?? undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // Search as staff type, once they pause.
    useEffect(() => {
        const search = memberSearch.trim();

        if (search === filters.member) {
            return;
        }

        const timer = window.setTimeout(
            () => applyFilters({ member: search }),
            300,
        );

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps -- applyFilters reads the latest filters on each render.
    }, [memberSearch, filters.member]);

    const isFiltered = Boolean(
        filters.member || filters.status || filters.from || filters.to,
    );
    const formatDate = (value: string | null) =>
        value
            ? new Intl.DateTimeFormat(locale, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(new Date(value))
            : '—';

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-6 px-8 pt-7 pb-12">
            <Head title={pageTitle(t('Reservations'))} />

            <div>
                <h1 className="m-0 text-[28px] font-semibold">
                    {t('Reservations')}
                </h1>
                <p className="mt-1 mb-0 text-admin-text-muted">
                    {t(
                        "Every member's reservations, newest first. Open one to change its books or status.",
                    )}
                </p>
            </div>

            <section
                aria-label={t('Filters')}
                className="flex flex-wrap items-end gap-4 rounded-[10px] border border-admin-border bg-admin-surface p-4"
            >
                <label className={cn(labelClassName, 'flex-[2_1_260px]')}>
                    {t('Member')}
                    <input
                        type="search"
                        value={memberSearch}
                        onChange={(event) =>
                            setMemberSearch(event.target.value)
                        }
                        placeholder={t('Name, email or card number')}
                        className={adminFieldClassName}
                    />
                </label>
                <label className={cn(labelClassName, 'flex-[1_1_180px]')}>
                    {t('Status')}
                    <select
                        value={filters.status ?? ''}
                        onChange={(event) =>
                            applyFilters({
                                status:
                                    (event.target
                                        .value as AdminReservationFilters['status']) ||
                                    null,
                            })
                        }
                        className={adminFieldClassName}
                    >
                        <option value="">{t('All statuses')}</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </select>
                </label>
                <label className={cn(labelClassName, 'flex-[1_1_150px]')}>
                    {t('Placed from')}
                    <input
                        type="date"
                        value={filters.from ?? ''}
                        max={filters.to ?? undefined}
                        onChange={(event) =>
                            applyFilters({ from: event.target.value || null })
                        }
                        className={adminFieldClassName}
                    />
                </label>
                <label className={cn(labelClassName, 'flex-[1_1_150px]')}>
                    {t('Placed to')}
                    <input
                        type="date"
                        value={filters.to ?? ''}
                        min={filters.from ?? undefined}
                        onChange={(event) =>
                            applyFilters({ to: event.target.value || null })
                        }
                        className={adminFieldClassName}
                    />
                </label>
                {isFiltered && (
                    <button
                        type="button"
                        onClick={() => {
                            setMemberSearch('');
                            applyFilters({
                                member: '',
                                status: null,
                                from: null,
                                to: null,
                            });
                        }}
                        className={adminButtonClassNames.secondary}
                    >
                        {t('Clear filters')}
                    </button>
                )}
            </section>

            <AdminCard
                title={
                    total === 1
                        ? t('1 reservation')
                        : t(':count reservations', {
                              count: new Intl.NumberFormat(locale).format(
                                  total,
                              ),
                          })
                }
            >
                {reservations.data.length === 0 ? (
                    <div className="px-5 py-10 text-center">
                        <p className="m-0 mb-1 text-[17px] font-semibold">
                            {t('No reservations match these filters')}
                        </p>
                        <p className="m-0 text-admin-text-muted">
                            {t('Try another member, status or date.')}
                        </p>
                    </div>
                ) : (
                    <InfiniteScroll
                        // Start over for new filters: the component keeps track of
                        // the pages it loaded, which belong to the previous results.
                        key={JSON.stringify(filters)}
                        data="reservations"
                        manual
                        onlyNext
                        preserveUrl
                        className="flex flex-col"
                        next={({ fetch, loading, hasMore }) =>
                            hasMore && (
                                <div className="flex justify-center border-t border-admin-border py-4">
                                    <button
                                        type="button"
                                        onClick={fetch}
                                        disabled={loading}
                                        className={cn(
                                            adminButtonClassNames.secondary,
                                            'disabled:cursor-wait',
                                        )}
                                    >
                                        {loading
                                            ? t('Loading…')
                                            : t('Show more')}
                                    </button>
                                </div>
                            )
                        }
                    >
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[760px] border-separate border-spacing-0 text-left text-sm">
                                <thead>
                                    <tr>
                                        <AdminTableHeading className="w-[10%]">
                                            {t('No.')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[26%]">
                                            {t('Member')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[28%]">
                                            {t('Books')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[16%]">
                                            {t('Placed')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[12%]">
                                            {t('Status')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[8%] text-right">
                                            <span className="sr-only">
                                                {t('Action')}
                                            </span>
                                        </AdminTableHeading>
                                    </tr>
                                </thead>
                                <tbody>
                                    {reservations.data.map((reservation) => (
                                        <tr
                                            key={reservation.id}
                                            className="hover:bg-admin-surface-sunken [&:last-child>*]:border-b-0"
                                        >
                                            <td
                                                className={cn(
                                                    cellClassName,
                                                    'text-admin-text-muted tabular-nums',
                                                )}
                                            >
                                                #{reservation.id}
                                            </td>
                                            <th
                                                scope="row"
                                                className={cn(
                                                    cellClassName,
                                                    'font-normal',
                                                )}
                                            >
                                                <span className="block font-medium">
                                                    {reservation.member
                                                        .full_name ??
                                                        reservation.member
                                                            .email}
                                                </span>
                                                <span className="block text-[13px] text-admin-text-muted">
                                                    {reservation.member
                                                        .card_number ??
                                                        reservation.member
                                                            .email}
                                                </span>
                                            </th>
                                            <td className={cellClassName}>
                                                {reservation.books_count > 1
                                                    ? t(
                                                          ':title + :count more',
                                                          {
                                                              title:
                                                                  reservation.first_book_title ??
                                                                  '',
                                                              count:
                                                                  reservation.books_count -
                                                                  1,
                                                          },
                                                      )
                                                    : reservation.first_book_title}
                                            </td>
                                            <td
                                                className={cn(
                                                    cellClassName,
                                                    'whitespace-nowrap text-admin-text-muted',
                                                )}
                                            >
                                                {formatDate(
                                                    reservation.reserved_at,
                                                )}
                                            </td>
                                            <td className={cellClassName}>
                                                <ReservationStatusPill
                                                    status={reservation.status}
                                                />
                                            </td>
                                            <td
                                                className={cn(
                                                    cellClassName,
                                                    'text-right',
                                                )}
                                            >
                                                <Link
                                                    href={show(reservation.id)}
                                                    aria-label={t(
                                                        'Open reservation #:id',
                                                        { id: reservation.id },
                                                    )}
                                                    className={
                                                        adminButtonClassNames.link
                                                    }
                                                >
                                                    {t('Open')}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </InfiniteScroll>
                )}
            </AdminCard>
        </main>
    );
}
