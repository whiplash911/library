import { Head, Link } from '@inertiajs/react';
import { AdminCard, AdminTableHeading } from '@/components/admin/admin-card';
import {
    AdminList,
    AdminListItem,
    AdminListText,
} from '@/components/admin/admin-list';
import { AdminStatCard } from '@/components/admin/admin-stat-card';
import {
    ReservationTaskPill,
    type ReservationTask,
} from '@/components/admin/reservation-status-pill';
import { useComingSoon } from '@/hooks/use-coming-soon';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { relativeDate } from '@/lib/relative-date';
import {
    index as reservationsIndex,
    show as reservationShow,
} from '@/routes/admin/reservations';

type OverviewProps = {
    stats: {
        members: { total: number; addedThisWeek: number };
        books: { total: number; addedThisWeek: number };
        reservations: { open: number; readyForPickup: number };
        overdue: { total: number; oldestDaysLate: number };
    };
    reservationsToHandle: {
        id: number;
        member: string;
        book: string;
        booksCount: number;
        status: ReservationTask;
        shelf: string | null;
    }[];
    overdueLoans: {
        id: number;
        member: string;
        book: string;
        daysLate: number;
    }[];
    recentBooks: {
        id: number;
        title: string;
        author: string;
        copies: number;
        addedAt: string | null;
    }[];
    newMembers: {
        id: number;
        fullName: string | null;
        firstName: string | null;
        lastName: string | null;
        joinedAt: string | null;
    }[];
};

const spineColours = ['#5C2E1A', '#8FA876', '#E9B44C', '#A4471F', '#C8643A'];

const linkButtonClassName =
    'cursor-pointer border-0 bg-transparent p-0 text-sm font-medium whitespace-nowrap text-admin-primary hover:text-admin-primary-hover hover:underline focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus';

export default function Overview({
    stats,
    reservationsToHandle,
    overdueLoans,
    recentBooks,
    newMembers,
}: OverviewProps) {
    const { t, locale, pageTitle } = useTranslation();
    const comingSoon = useComingSoon();
    const formatNumber = (value: number) =>
        new Intl.NumberFormat(locale).format(value);
    const today = new Intl.DateTimeFormat(locale, { dateStyle: 'full' }).format(
        new Date(),
    );

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-6 px-8 pt-7 pb-12">
            <Head title={pageTitle(t('Overview'))} />

            <div>
                <h1 className="m-0 text-[28px] font-semibold">
                    {t('Overview')}
                </h1>
                <p className="mt-1 mb-0 text-admin-text-muted">
                    {today.charAt(0).toLocaleUpperCase(locale) + today.slice(1)}
                    {' · '}
                    {t('what needs attention today')}
                </p>
            </div>

            <div className="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
                <AdminStatCard
                    label={t('Active members')}
                    value={formatNumber(stats.members.total)}
                    note={t('+:count this week', {
                        count: stats.members.addedThisWeek,
                    })}
                    noteClassName="font-medium text-admin-success"
                />
                <AdminStatCard
                    label={t('Books in catalogue')}
                    value={formatNumber(stats.books.total)}
                    note={t(':count added this week', {
                        count: stats.books.addedThisWeek,
                    })}
                />
                <AdminStatCard
                    label={t('Open reservations')}
                    value={formatNumber(stats.reservations.open)}
                    note={t(':count ready for pick-up', {
                        count: stats.reservations.readyForPickup,
                    })}
                    noteClassName="font-medium text-admin-primary"
                />
                <AdminStatCard
                    label={t('Overdue loans')}
                    value={formatNumber(stats.overdue.total)}
                    note={t('oldest :count days late', {
                        count: stats.overdue.oldestDaysLate,
                    })}
                    isAlert
                />
            </div>

            <div className="flex flex-wrap items-start gap-6">
                <AdminCard
                    title={t('Reservations to handle')}
                    action={
                        <Link
                            href={reservationsIndex()}
                            className={cn(linkButtonClassName, 'no-underline')}
                        >
                            {t('All reservations')}
                        </Link>
                    }
                    className="flex-[2_1_520px]"
                >
                    {reservationsToHandle.length === 0 ? (
                        <p className="m-0 px-5 py-6 text-admin-text-muted">
                            {t('No reservations waiting.')}
                        </p>
                    ) : (
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[560px] border-separate border-spacing-0 text-left text-sm">
                                <thead>
                                    <tr>
                                        <AdminTableHeading className="w-[26%]">
                                            {t('Member')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[34%]">
                                            {t('Book')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[22%]">
                                            {t('Status')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[18%] text-right">
                                            {t('Action')}
                                        </AdminTableHeading>
                                    </tr>
                                </thead>
                                <tbody>
                                    {reservationsToHandle.map((reservation) => (
                                        <tr
                                            key={reservation.id}
                                            className="[&:last-child>*]:border-b-0"
                                        >
                                            <th
                                                scope="row"
                                                className="border-b border-admin-border px-5 py-3 font-medium"
                                            >
                                                {reservation.member}
                                            </th>
                                            <td className="border-b border-admin-border px-5 py-3">
                                                {reservation.booksCount > 1
                                                    ? t(
                                                          ':title + :count more',
                                                          {
                                                              title: reservation.book,
                                                              count:
                                                                  reservation.booksCount -
                                                                  1,
                                                          },
                                                      )
                                                    : reservation.book}
                                            </td>
                                            <td className="border-b border-admin-border px-5 py-3">
                                                <ReservationTaskPill
                                                    task={reservation.status}
                                                    shelf={reservation.shelf}
                                                />
                                            </td>
                                            <td className="border-b border-admin-border px-5 py-3 text-right">
                                                <Link
                                                    href={reservationShow(
                                                        reservation.id,
                                                    )}
                                                    className={cn(
                                                        linkButtonClassName,
                                                        'font-semibold whitespace-normal no-underline',
                                                    )}
                                                >
                                                    {reservation.status ===
                                                    'pull-from-shelf'
                                                        ? t('Mark ready')
                                                        : t('Hand over')}
                                                </Link>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </AdminCard>

                <AdminCard
                    title={t('Overdue')}
                    action={
                        <button
                            type="button"
                            onClick={comingSoon}
                            className={linkButtonClassName}
                        >
                            {t('See all :count', {
                                count: stats.overdue.total,
                            })}
                        </button>
                    }
                    className="flex-[1_1_300px]"
                >
                    <AdminList>
                        {overdueLoans.map((loan) => (
                            <AdminListItem key={loan.id}>
                                <AdminListText
                                    primary={loan.member}
                                    meta={loan.book}
                                />
                                <span className="text-[13px] font-semibold whitespace-nowrap text-admin-danger">
                                    {loan.daysLate === 1
                                        ? t('1 day')
                                        : t(':count days', {
                                              count: loan.daysLate,
                                          })}
                                </span>
                            </AdminListItem>
                        ))}
                    </AdminList>
                    <div className="border-t border-admin-border px-5 py-3.5">
                        <button
                            type="button"
                            onClick={comingSoon}
                            className="h-10 w-full cursor-pointer rounded-lg border border-admin-field-border bg-admin-surface text-sm font-medium text-admin-text hover:bg-admin-surface-sunken focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus"
                        >
                            {t('Send reminders to all')}
                        </button>
                    </div>
                </AdminCard>
            </div>

            <div className="flex flex-wrap items-start gap-6">
                <AdminCard
                    title={t('Recently added books')}
                    action={
                        <button
                            type="button"
                            onClick={comingSoon}
                            className={linkButtonClassName}
                        >
                            {t('Manage books')}
                        </button>
                    }
                    className="flex-[1_1_380px]"
                >
                    <AdminList>
                        {recentBooks.map((book) => (
                            <AdminListItem key={book.id}>
                                <span
                                    aria-hidden="true"
                                    className="h-[42px] w-[30px] shrink-0 rounded-[3px]"
                                    style={{
                                        background:
                                            spineColours[
                                                book.id % spineColours.length
                                            ],
                                    }}
                                />
                                <AdminListText
                                    primary={book.title}
                                    meta={`${book.author} · ${
                                        book.copies === 1
                                            ? t('1 copy')
                                            : t(':count copies', {
                                                  count: book.copies,
                                              })
                                    }`}
                                />
                                <span className="text-[13px] text-admin-text-muted">
                                    {book.addedAt &&
                                        relativeDate(book.addedAt, locale)}
                                </span>
                            </AdminListItem>
                        ))}
                    </AdminList>
                </AdminCard>

                <AdminCard
                    title={t('New members')}
                    action={
                        <button
                            type="button"
                            onClick={comingSoon}
                            className={linkButtonClassName}
                        >
                            {t('Manage users')}
                        </button>
                    }
                    className="flex-[1_1_380px]"
                >
                    {newMembers.length === 0 ? (
                        <p className="m-0 px-5 py-4 text-admin-text-muted">
                            {t('No members have completed registration yet.')}
                        </p>
                    ) : (
                        <AdminList>
                            {newMembers.map((member) => (
                                <AdminListItem key={member.id}>
                                    <span
                                        aria-hidden="true"
                                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-admin-primary-soft text-[13px] font-bold text-admin-primary-hover"
                                    >
                                        {`${member.firstName?.charAt(0) ?? ''}${member.lastName?.charAt(0) ?? ''}`.toUpperCase()}
                                    </span>
                                    <AdminListText
                                        primary={member.fullName ?? ''}
                                        meta={
                                            member.joinedAt
                                                ? t('Member · joined :when', {
                                                      when: relativeDate(
                                                          member.joinedAt,
                                                          locale,
                                                      ).toLocaleLowerCase(
                                                          locale,
                                                      ),
                                                  })
                                                : t('Member')
                                        }
                                    />
                                    <button
                                        type="button"
                                        onClick={comingSoon}
                                        className={linkButtonClassName}
                                    >
                                        {t('View')}
                                    </button>
                                </AdminListItem>
                            ))}
                        </AdminList>
                    )}
                </AdminCard>
            </div>
        </main>
    );
}
