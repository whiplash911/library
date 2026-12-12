import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { AdminCard, AdminTableHeading } from '@/components/admin/admin-card';
import { LoanStatusPill } from '@/components/admin/loan-status-pill';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home as adminHome } from '@/routes/admin';
import { edit as editBook } from '@/routes/admin/books';
import { index } from '@/routes/admin/loans';
import { returnMethod as returnItem } from '@/routes/admin/loans/items';
import { show as showReservation } from '@/routes/admin/reservations';
import { show as showUser } from '@/routes/admin/users';
import type { AdminLoan } from '@/types';

const cellClassName = 'border-b border-admin-border px-5 py-3 align-middle';

/** A label and its value in the loan's details. */
function Detail({
    label,
    children,
}: {
    label: string;
    children: React.ReactNode;
}) {
    return (
        <div className="flex flex-col gap-0.5">
            <dt className="text-[13px] font-medium text-admin-text-muted">
                {label}
            </dt>
            <dd className="m-0">{children}</dd>
        </div>
    );
}

export default function LoanShow({ loan }: { loan: AdminLoan }) {
    const { t, locale, pageTitle } = useTranslation();
    const [returningId, setReturningId] = useState<number | null>(null);

    const formatDate = (value: string | null) =>
        value
            ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(
                  new Date(value),
              )
            : '—';
    // A `Y-m-d` day, shown as a calendar date whatever the browser's timezone.
    const formatDay = (value: string) =>
        new Intl.DateTimeFormat(locale, {
            dateStyle: 'long',
            timeZone: 'UTC',
        }).format(new Date(`${value}T00:00:00Z`));

    const markReturned = (itemId: number) => {
        router.put(
            returnItem.url({ loan: loan.id, item: itemId }),
            {},
            {
                preserveScroll: true,
                onStart: () => setReturningId(itemId),
                onFinish: () => setReturningId(null),
                onError: (errors) => {
                    const message = Object.values(errors)[0];

                    if (message) {
                        toast.error(message);
                    }
                },
            },
        );
    };

    const heading = t('Loan #:id', { id: loan.id });
    const memberName = loan.member.full_name ?? loan.member.email;

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-5 px-8 pt-7 pb-12">
            <Head title={pageTitle(heading)} />

            <div className="flex flex-col gap-1">
                <nav
                    aria-label={t('Breadcrumb')}
                    className="text-[13px] text-admin-text-muted"
                >
                    <Link href={adminHome()} className="text-admin-text-muted">
                        {t('Administration')}
                    </Link>{' '}
                    /{' '}
                    <Link href={index()} className="text-admin-text-muted">
                        {t('Loans')}
                    </Link>{' '}
                    / {heading}
                </nav>
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="m-0 text-[28px] font-semibold">{heading}</h1>
                    <LoanStatusPill status={loan.status} />
                </div>
            </div>

            <div className="flex flex-wrap items-start gap-5">
                <AdminCard title={t('Member')} className="flex-[1_1_300px]">
                    <dl className="m-0 flex flex-col gap-3 p-5">
                        <Detail label={t('Name')}>
                            <Link
                                href={showUser(loan.member.id)}
                                className={adminButtonClassNames.link}
                            >
                                {memberName}
                            </Link>
                        </Detail>
                        <Detail label={t('Email')}>{loan.member.email}</Detail>
                        <Detail label={t('Card number')}>
                            {loan.member.card_number ?? '—'}
                        </Detail>
                    </dl>
                </AdminCard>

                <AdminCard title={t('Loan')} className="flex-[2_1_420px]">
                    <dl className="m-0 grid grid-cols-1 gap-3 p-5 sm:grid-cols-2">
                        <Detail label={t('Lent on')}>
                            {formatDate(loan.loaned_at)}
                        </Detail>
                        <Detail label={t('Return date')}>
                            <span
                                className={cn(
                                    loan.status === 'overdue' &&
                                        'font-semibold text-admin-danger',
                                )}
                            >
                                {formatDay(loan.due_on)}
                            </span>
                        </Detail>
                        <Detail label={t('Lent by')}>
                            {loan.lent_by ?? '—'}
                        </Detail>
                        <Detail label={t('Returned on')}>
                            {formatDate(loan.returned_at)}
                        </Detail>
                        <Detail label={t('From reservation')}>
                            {loan.reservation_id ? (
                                <Link
                                    href={showReservation(loan.reservation_id)}
                                    className={adminButtonClassNames.link}
                                >
                                    {t('Reservation #:id', {
                                        id: loan.reservation_id,
                                    })}
                                </Link>
                            ) : (
                                t('Lent at the desk')
                            )}
                        </Detail>
                    </dl>
                </AdminCard>
            </div>

            <AdminCard
                title={
                    loan.items.length === 1
                        ? t('1 book')
                        : t(':count books', { count: loan.items.length })
                }
            >
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[720px] border-separate border-spacing-0 text-left text-sm">
                        <thead>
                            <tr>
                                <AdminTableHeading>
                                    {t('Book')}
                                </AdminTableHeading>
                                <AdminTableHeading>
                                    {t('Copy')}
                                </AdminTableHeading>
                                <AdminTableHeading>
                                    {t('Status')}
                                </AdminTableHeading>
                                <AdminTableHeading>
                                    {t('Returned on')}
                                </AdminTableHeading>
                                <AdminTableHeading className="text-right">
                                    <span className="sr-only">
                                        {t('Action')}
                                    </span>
                                </AdminTableHeading>
                            </tr>
                        </thead>
                        <tbody>
                            {loan.items.map((item) => (
                                <tr
                                    key={item.id}
                                    className="[&:last-child>*]:border-b-0"
                                >
                                    <th
                                        scope="row"
                                        className={cn(
                                            cellClassName,
                                            'font-normal',
                                        )}
                                    >
                                        <Link
                                            href={editBook(item.book.id)}
                                            className="block font-medium text-admin-text no-underline hover:underline"
                                        >
                                            {item.book.title}
                                        </Link>
                                        {item.book.authors &&
                                            item.book.authors.length > 0 && (
                                                <span className="block text-[13px] text-admin-text-muted">
                                                    {item.book.authors.join(
                                                        ', ',
                                                    )}
                                                </span>
                                            )}
                                    </th>
                                    <td
                                        className={cn(
                                            cellClassName,
                                            'font-mono text-[13px]',
                                        )}
                                    >
                                        #{item.copy_id}
                                    </td>
                                    <td className={cellClassName}>
                                        <LoanStatusPill status={item.status} />
                                    </td>
                                    <td
                                        className={cn(
                                            cellClassName,
                                            'whitespace-nowrap text-admin-text-muted',
                                        )}
                                    >
                                        {formatDate(item.returned_at)}
                                    </td>
                                    <td
                                        className={cn(
                                            cellClassName,
                                            'text-right',
                                        )}
                                    >
                                        {item.status === 'on_loan' && (
                                            <button
                                                type="button"
                                                onClick={() =>
                                                    markReturned(item.id)
                                                }
                                                disabled={returningId !== null}
                                                aria-label={t(
                                                    'Mark “:title” as returned',
                                                    { title: item.book.title },
                                                )}
                                                className={cn(
                                                    adminButtonClassNames.secondary,
                                                    'inline-flex h-8 items-center gap-2 px-3 text-[13px]',
                                                )}
                                            >
                                                {returningId === item.id && (
                                                    <Spinner className="size-4" />
                                                )}
                                                {t('Mark returned')}
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </AdminCard>
        </main>
    );
}
