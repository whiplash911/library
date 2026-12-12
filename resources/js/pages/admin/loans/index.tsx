import { Head, InfiniteScroll, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { AdminCard, AdminTableHeading } from '@/components/admin/admin-card';
import {
    adminButtonClassNames,
    adminFieldClassName,
} from '@/components/admin/admin-button-styles';
import { LoanStatusPill } from '@/components/admin/loan-status-pill';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { create, index, show } from '@/routes/admin/loans';
import type { AdminLoanFilters, AdminLoan, LoanStatusOption } from '@/types';

type LoansProps = {
    /** The pages loaded so far; "Show more" appends the next one. */
    loans: { data: AdminLoan[] };
    /** Loans matching the filters, across all pages. */
    total: number;
    filters: AdminLoanFilters;
    statuses: LoanStatusOption[];
};

const labelClassName =
    'flex flex-col gap-1.5 text-[13px] font-medium text-admin-text-muted';
const cellClassName = 'border-b border-admin-border px-5 py-3 align-middle';

export default function Loans({ loans, total, filters, statuses }: LoansProps) {
    const { t, locale, pageTitle } = useTranslation();
    const [memberSearch, setMemberSearch] = useState(filters.member);

    const applyFilters = (changes: Partial<AdminLoanFilters>) => {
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
            ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(
                  new Date(value),
              )
            : '—';
    // A `Y-m-d` day, shown as a calendar date whatever the browser's timezone.
    const formatDay = (value: string) =>
        new Intl.DateTimeFormat(locale, {
            dateStyle: 'medium',
            timeZone: 'UTC',
        }).format(new Date(`${value}T00:00:00Z`));

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-6 px-8 pt-7 pb-12">
            <Head title={pageTitle(t('Loans'))} />

            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="m-0 text-[28px] font-semibold">
                        {t('Loans')}
                    </h1>
                    <p className="mt-1 mb-0 text-admin-text-muted">
                        {t(
                            'Books members have taken home, newest first. Open a loan to take books back.',
                        )}
                    </p>
                </div>
                <Link href={create()} className={adminButtonClassNames.primary}>
                    {t('New loan')}
                </Link>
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
                                        .value as AdminLoanFilters['status']) ||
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
                    {t('Lent from')}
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
                    {t('Lent to')}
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
                        ? t('1 loan')
                        : t(':count loans', {
                              count: new Intl.NumberFormat(locale).format(
                                  total,
                              ),
                          })
                }
            >
                {loans.data.length === 0 ? (
                    <div className="px-5 py-10 text-center">
                        <p className="m-0 mb-1 text-[17px] font-semibold">
                            {t('No loans match these filters')}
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
                        data="loans"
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
                            <table className="w-full min-w-[820px] border-separate border-spacing-0 text-left text-sm">
                                <thead>
                                    <tr>
                                        <AdminTableHeading className="w-[8%]">
                                            {t('No.')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[24%]">
                                            {t('Member')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[28%]">
                                            {t('Books')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[12%]">
                                            {t('Lent')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[12%]">
                                            {t('Due')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[10%]">
                                            {t('Status')}
                                        </AdminTableHeading>
                                        <AdminTableHeading className="w-[6%] text-right">
                                            <span className="sr-only">
                                                {t('Action')}
                                            </span>
                                        </AdminTableHeading>
                                    </tr>
                                </thead>
                                <tbody>
                                    {loans.data.map((loan) => {
                                        const titles = loan.items.map(
                                            (item) => item.book.title,
                                        );

                                        return (
                                            <tr
                                                key={loan.id}
                                                className="hover:bg-admin-surface-sunken [&:last-child>*]:border-b-0"
                                            >
                                                <td
                                                    className={cn(
                                                        cellClassName,
                                                        'text-admin-text-muted tabular-nums',
                                                    )}
                                                >
                                                    #{loan.id}
                                                </td>
                                                <th
                                                    scope="row"
                                                    className={cn(
                                                        cellClassName,
                                                        'font-normal',
                                                    )}
                                                >
                                                    <span className="block font-medium">
                                                        {loan.member
                                                            .full_name ??
                                                            loan.member.email}
                                                    </span>
                                                    <span className="block text-[13px] text-admin-text-muted">
                                                        {loan.member
                                                            .card_number ??
                                                            loan.member.email}
                                                    </span>
                                                </th>
                                                <td className={cellClassName}>
                                                    {titles.length > 2
                                                        ? t(
                                                              ':title + :count more',
                                                              {
                                                                  title: titles
                                                                      .slice(
                                                                          0,
                                                                          2,
                                                                      )
                                                                      .join(
                                                                          ', ',
                                                                      ),
                                                                  count:
                                                                      titles.length -
                                                                      2,
                                                              },
                                                          )
                                                        : titles.join(', ')}
                                                </td>
                                                <td
                                                    className={cn(
                                                        cellClassName,
                                                        'whitespace-nowrap text-admin-text-muted',
                                                    )}
                                                >
                                                    {formatDate(loan.loaned_at)}
                                                </td>
                                                <td
                                                    className={cn(
                                                        cellClassName,
                                                        'whitespace-nowrap',
                                                        loan.status ===
                                                            'overdue'
                                                            ? 'font-semibold text-admin-danger'
                                                            : 'text-admin-text-muted',
                                                    )}
                                                >
                                                    {formatDay(loan.due_on)}
                                                </td>
                                                <td className={cellClassName}>
                                                    <LoanStatusPill
                                                        status={loan.status}
                                                    />
                                                </td>
                                                <td
                                                    className={cn(
                                                        cellClassName,
                                                        'text-right',
                                                    )}
                                                >
                                                    <Link
                                                        href={show(loan.id)}
                                                        aria-label={t(
                                                            'Open loan #:id',
                                                            { id: loan.id },
                                                        )}
                                                        className={
                                                            adminButtonClassNames.link
                                                        }
                                                    >
                                                        {t('Open')}
                                                    </Link>
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>
                    </InfiniteScroll>
                )}
            </AdminCard>
        </main>
    );
}
