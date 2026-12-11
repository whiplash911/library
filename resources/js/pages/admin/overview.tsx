import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { useComingSoon } from '@/hooks/use-coming-soon';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { relativeDate } from '@/lib/relative-date';

type ReservationStatus = 'ready' | 'expires-today' | 'pull-from-shelf';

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
        status: ReservationStatus;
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
                <StatCard
                    label={t('Active members')}
                    value={formatNumber(stats.members.total)}
                    note={t('+:count this week', {
                        count: stats.members.addedThisWeek,
                    })}
                    noteClassName="font-medium text-admin-success"
                />
                <StatCard
                    label={t('Books in catalogue')}
                    value={formatNumber(stats.books.total)}
                    note={t(':count added this week', {
                        count: stats.books.addedThisWeek,
                    })}
                />
                <StatCard
                    label={t('Open reservations')}
                    value={formatNumber(stats.reservations.open)}
                    note={t(':count ready for pick-up', {
                        count: stats.reservations.readyForPickup,
                    })}
                    noteClassName="font-medium text-admin-primary"
                />
                <StatCard
                    label={t('Overdue loans')}
                    value={formatNumber(stats.overdue.total)}
                    note={t('oldest :count days late', {
                        count: stats.overdue.oldestDaysLate,
                    })}
                    isAlert
                />
            </div>

            <div className="flex flex-wrap items-start gap-6">
                <Card
                    title={t('Reservations to handle')}
                    action={
                        <button
                            type="button"
                            onClick={comingSoon}
                            className={linkButtonClassName}
                        >
                            {t('All reservations')}
                        </button>
                    }
                    className="flex-[2_1_520px]"
                >
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[560px] border-separate border-spacing-0 text-left text-sm">
                            <thead>
                                <tr>
                                    <TableHeading className="w-[26%]">
                                        {t('Member')}
                                    </TableHeading>
                                    <TableHeading className="w-[34%]">
                                        {t('Book')}
                                    </TableHeading>
                                    <TableHeading className="w-[22%]">
                                        {t('Status')}
                                    </TableHeading>
                                    <TableHeading className="w-[18%] text-right">
                                        {t('Action')}
                                    </TableHeading>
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
                                            {reservation.book}
                                        </td>
                                        <td className="border-b border-admin-border px-5 py-3">
                                            <ReservationPill
                                                status={reservation.status}
                                                shelf={reservation.shelf}
                                            />
                                        </td>
                                        <td className="border-b border-admin-border px-5 py-3 text-right">
                                            <button
                                                type="button"
                                                onClick={comingSoon}
                                                className={cn(
                                                    linkButtonClassName,
                                                    'font-semibold whitespace-normal',
                                                )}
                                            >
                                                {reservation.status ===
                                                'pull-from-shelf'
                                                    ? t('Mark ready')
                                                    : t('Hand over')}
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </Card>

                <Card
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
                    <List>
                        {overdueLoans.map((loan) => (
                            <ListItem key={loan.id}>
                                <ListText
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
                            </ListItem>
                        ))}
                    </List>
                    <div className="border-t border-admin-border px-5 py-3.5">
                        <button
                            type="button"
                            onClick={comingSoon}
                            className="h-10 w-full cursor-pointer rounded-lg border border-admin-field-border bg-admin-surface text-sm font-medium text-admin-text hover:bg-admin-surface-sunken focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus"
                        >
                            {t('Send reminders to all')}
                        </button>
                    </div>
                </Card>
            </div>

            <div className="flex flex-wrap items-start gap-6">
                <Card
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
                    <List>
                        {recentBooks.map((book) => (
                            <ListItem key={book.id}>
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
                                <ListText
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
                            </ListItem>
                        ))}
                    </List>
                </Card>

                <Card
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
                        <List>
                            {newMembers.map((member) => (
                                <ListItem key={member.id}>
                                    <span
                                        aria-hidden="true"
                                        className="flex size-9 shrink-0 items-center justify-center rounded-full bg-admin-primary-soft text-[13px] font-bold text-admin-primary-hover"
                                    >
                                        {`${member.firstName?.charAt(0) ?? ''}${member.lastName?.charAt(0) ?? ''}`.toUpperCase()}
                                    </span>
                                    <ListText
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
                                </ListItem>
                            ))}
                        </List>
                    )}
                </Card>
            </div>
        </main>
    );
}

function StatCard({
    label,
    value,
    note,
    noteClassName,
    isAlert = false,
}: {
    label: string;
    value: string;
    note: string;
    noteClassName?: string;
    isAlert?: boolean;
}) {
    return (
        <div
            className={cn(
                'flex flex-col gap-1.5 rounded-[10px] border bg-admin-surface p-[18px]',
                isAlert ? 'border-admin-danger-border' : 'border-admin-border',
            )}
        >
            <span
                className={cn(
                    'text-[13px] font-medium',
                    isAlert ? 'text-admin-danger' : 'text-admin-text-muted',
                )}
            >
                {label}
            </span>
            <span
                className={cn(
                    'text-[30px] leading-[1.1] font-semibold',
                    isAlert && 'text-admin-danger',
                )}
            >
                {value}
            </span>
            <span
                className={cn(
                    'text-[13px] text-admin-text-muted',
                    noteClassName,
                )}
            >
                {note}
            </span>
        </div>
    );
}

function Card({
    title,
    action,
    className,
    children,
}: {
    title: string;
    action: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'min-w-0 overflow-hidden rounded-[10px] border border-admin-border bg-admin-surface',
                className,
            )}
        >
            <div className="flex items-center justify-between gap-3 border-b border-admin-border px-5 py-4">
                <h2 className="m-0 text-[17px] font-semibold">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}

function TableHeading({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    return (
        <th
            scope="col"
            className={cn(
                'border-b border-admin-border bg-admin-surface-sunken px-5 py-3 text-xs font-semibold tracking-[0.04em] text-admin-text-muted uppercase',
                className,
            )}
        >
            {children}
        </th>
    );
}

function ReservationPill({
    status,
    shelf,
}: {
    status: ReservationStatus;
    shelf: string | null;
}) {
    const { t } = useTranslation();
    const pills: Record<
        ReservationStatus,
        { label: string; className: string }
    > = {
        ready: {
            label: shelf ? t('Ready · shelf :shelf', { shelf }) : t('Ready'),
            className: 'bg-admin-primary-soft text-admin-primary-hover',
        },
        'expires-today': {
            label: t('Hold expires today'),
            className: 'bg-admin-warning-soft text-admin-warning',
        },
        'pull-from-shelf': {
            label: t('Pull from shelf'),
            className: 'bg-admin-neutral-soft text-admin-neutral-text',
        },
    };

    return (
        <span
            className={cn(
                'inline-block rounded-full px-[9px] py-[3px] text-xs font-semibold whitespace-nowrap',
                pills[status].className,
            )}
        >
            {pills[status].label}
        </span>
    );
}

function List({ children }: { children: ReactNode }) {
    return <ul className="m-0 list-none p-0">{children}</ul>;
}

function ListItem({ children }: { children: ReactNode }) {
    return (
        <li className="flex items-center gap-3.5 border-b border-admin-border px-5 py-3 last:border-b-0">
            {children}
        </li>
    );
}

function ListText({ primary, meta }: { primary: string; meta: string }) {
    return (
        <div className="flex min-w-0 grow flex-col gap-0.5">
            <span>{primary}</span>
            <span className="text-[13px] text-admin-text-muted">{meta}</span>
        </div>
    );
}
