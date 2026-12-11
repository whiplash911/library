import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { AdminTableHeading } from '@/components/admin/admin-card';
import { AdminPagination } from '@/components/admin/admin-pagination';
import { UserStatusPill } from '@/components/admin/user-status-pill';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home as adminHome } from '@/routes/admin';
import { create, index, show } from '@/routes/admin/users';
import type {
    AdminUser,
    AdminUserCounts,
    AdminUserFilters,
    Paginated,
    UserStatus,
} from '@/types';

type UsersProps = {
    users: Paginated<AdminUser>;
    /** Users matching the search, in total and by status. */
    counts: AdminUserCounts;
    filters: AdminUserFilters;
};

const cellClassName = 'border-b border-admin-border px-5 py-3 align-middle';

/** The first letter of up to two words of the name, e.g. "МП". */
function initials(user: AdminUser): string {
    const name = user.full_name ?? user.email;

    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

export default function Users({ users, counts, filters }: UsersProps) {
    const { t, locale, pageTitle } = useTranslation();
    const [search, setSearch] = useState(filters.search);

    const applyFilters = (changes: Partial<AdminUserFilters>) => {
        const next = { ...filters, ...changes };

        router.get(
            index(),
            {
                search: next.search || undefined,
                status: next.status ?? undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // Search as staff type, once they pause.
    useEffect(() => {
        const query = search.trim();

        if (query === filters.search) {
            return;
        }

        const timer = window.setTimeout(
            () => applyFilters({ search: query }),
            300,
        );

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps -- applyFilters reads the latest filters on each render.
    }, [search, filters.search]);

    const number = new Intl.NumberFormat(locale);
    const formatDate = (value: string | null) =>
        value
            ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(
                  new Date(value),
              )
            : '—';
    const tabs: { status: UserStatus | null; label: string; count: number }[] =
        [
            { status: null, label: t('All'), count: counts.all },
            {
                status: 'active',
                label: t('Active users'),
                count: counts.active,
            },
            {
                status: 'pending',
                label: t('Pending users'),
                count: counts.pending,
            },
            {
                status: 'suspended',
                label: t('Suspended users'),
                count: counts.suspended,
            },
        ];
    const isFiltered = Boolean(filters.search || filters.status);
    const { from, to, total } = users.meta;

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-6 px-8 pt-7 pb-12">
            <Head title={pageTitle(t('Users'))} />

            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <nav
                        aria-label={t('Breadcrumb')}
                        className="text-[13px] text-admin-text-muted"
                    >
                        <Link
                            href={adminHome()}
                            className="text-admin-text-muted"
                        >
                            {t('Administration')}
                        </Link>{' '}
                        / {t('Users')}
                    </nav>
                    <h1 className="mt-1 mb-1 text-[28px] font-semibold">
                        {t('Users')}
                    </h1>
                    <p className="m-0 text-admin-text-muted">
                        {t('Library members and staff accounts.')}
                    </p>
                </div>
                <Link
                    href={create()}
                    className={cn(
                        adminButtonClassNames.primary,
                        'inline-flex items-center no-underline',
                    )}
                >
                    {t('+ Register member')}
                </Link>
            </div>

            <section className="min-w-0 overflow-hidden rounded-[10px] border border-admin-border bg-admin-surface">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-admin-border px-5 py-4">
                    <div className="relative max-w-[420px] flex-[1_1_300px]">
                        <label htmlFor="user-search" className="sr-only">
                            {t('Search users by name or email')}
                        </label>
                        <svg
                            width="18"
                            height="18"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            aria-hidden="true"
                            className="absolute top-[13px] left-3.5 text-admin-text-muted"
                        >
                            <circle cx="11" cy="11" r="7" />
                            <path d="M20 20l-4-4" />
                        </svg>
                        <input
                            id="user-search"
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={t('Search by name or email…')}
                            className="h-11 w-full rounded-lg border border-admin-field-border bg-admin-surface-sunken pr-3.5 pl-[42px] text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus"
                        />
                    </div>
                    <div
                        role="group"
                        aria-label={t('Filter by status')}
                        className="flex flex-wrap gap-1.5"
                    >
                        {tabs.map((tab) => {
                            const isPressed = filters.status === tab.status;

                            return (
                                <button
                                    key={tab.status ?? 'all'}
                                    type="button"
                                    aria-pressed={isPressed}
                                    onClick={() =>
                                        applyFilters({ status: tab.status })
                                    }
                                    className={cn(
                                        'flex h-10 cursor-pointer items-center gap-2 rounded-lg border px-3 text-sm font-medium focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus',
                                        isPressed
                                            ? 'border-admin-sidebar bg-admin-sidebar text-white'
                                            : 'border-admin-field-border bg-admin-surface text-admin-text hover:bg-admin-surface-sunken',
                                    )}
                                >
                                    {tab.label}
                                    <span
                                        className={cn(
                                            'min-w-5 rounded-full px-1.5 text-xs font-semibold tabular-nums',
                                            isPressed
                                                ? 'bg-admin-sidebar-active text-white'
                                                : 'bg-admin-neutral-soft text-admin-neutral-text',
                                        )}
                                    >
                                        {number.format(tab.count)}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </div>

                {users.data.length === 0 ? (
                    <div className="px-5 py-10 text-center">
                        <p className="m-0 mb-1.5 text-base font-semibold">
                            {t('No users match your search')}
                        </p>
                        <p className="m-0 text-sm text-admin-text-muted">
                            {t(
                                'Check the spelling, or clear the status filter.',
                            )}
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[760px] border-separate border-spacing-0 text-left text-sm">
                            <thead>
                                <tr>
                                    <AdminTableHeading className="w-[40%]">
                                        {t('User')}
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[14%]">
                                        {t('Role')}
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[18%]">
                                        {t('Status')}
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[14%]">
                                        {t('Registered')}
                                        <span aria-hidden="true"> ↓</span>
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[14%] text-right">
                                        {t('Profile')}
                                    </AdminTableHeading>
                                </tr>
                            </thead>
                            <tbody>
                                {users.data.map((user) => (
                                    <tr
                                        key={user.id}
                                        className="hover:bg-admin-surface-sunken [&:last-child>*]:border-b-0"
                                    >
                                        <th
                                            scope="row"
                                            className={cn(
                                                cellClassName,
                                                'font-normal',
                                            )}
                                        >
                                            <div className="flex items-center gap-3">
                                                <span
                                                    aria-hidden="true"
                                                    className="flex size-9 shrink-0 items-center justify-center rounded-full bg-admin-primary-soft text-[13px] font-bold text-admin-primary-hover"
                                                >
                                                    {initials(user)}
                                                </span>
                                                <div className="min-w-0">
                                                    <span className="block font-semibold">
                                                        {user.full_name ??
                                                            user.email}
                                                    </span>
                                                    <span className="block text-[13px] text-admin-text-muted">
                                                        {user.email}
                                                    </span>
                                                </div>
                                            </div>
                                        </th>
                                        <td className={cellClassName}>
                                            {user.role === 'admin'
                                                ? t('Administrator')
                                                : t('Member')}
                                        </td>
                                        <td className={cellClassName}>
                                            <UserStatusPill
                                                status={user.status}
                                            />
                                        </td>
                                        <td
                                            className={cn(
                                                cellClassName,
                                                'whitespace-nowrap text-admin-neutral-text',
                                            )}
                                        >
                                            {formatDate(
                                                user.registered_at ??
                                                    user.invited_at,
                                            )}
                                        </td>
                                        <td
                                            className={cn(
                                                cellClassName,
                                                'text-right',
                                            )}
                                        >
                                            <Link
                                                href={show(user.id)}
                                                aria-label={t(
                                                    'View profile of :name',
                                                    {
                                                        name:
                                                            user.full_name ??
                                                            user.email,
                                                    },
                                                )}
                                                className="font-semibold whitespace-nowrap text-admin-primary"
                                            >
                                                {t('View profile →')}
                                            </Link>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}

                {users.data.length > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-admin-border px-5 py-3.5 text-sm text-admin-text-muted">
                        <span>
                            {isFiltered
                                ? total === 1
                                    ? t('1 user matches your filters')
                                    : t(':count users match your filters', {
                                          count: number.format(total),
                                      })
                                : t('Showing :from–:to of :total users', {
                                      from: number.format(from ?? 0),
                                      to: number.format(to ?? 0),
                                      total: number.format(total),
                                  })}
                        </span>
                        <AdminPagination paginator={users} />
                    </div>
                )}
            </section>
        </main>
    );
}
