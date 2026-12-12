import { Link, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AdminBrand } from '@/components/admin/admin-brand';
import { LanguageSwitcher } from '@/components/library/language-switcher';
import { useComingSoon } from '@/hooks/use-coming-soon';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import { home as adminHome, logout } from '@/routes/admin';
import { index as loansIndex } from '@/routes/admin/loans';
import { index as reservationsIndex } from '@/routes/admin/reservations';
import { index as booksIndex } from '@/routes/admin/books';
import { index as usersIndex } from '@/routes/admin/users';

const menuItemClassName =
    'flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-lg border-0 bg-transparent px-3 text-left text-[15px] font-medium text-admin-sidebar-text no-underline hover:bg-white/5 hover:text-white focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus';

export function AdminSidebar() {
    const { auth } = usePage().props;
    const { t } = useTranslation();
    const { isCurrentUrl, isCurrentOrParentUrl } = useCurrentUrl();
    const comingSoon = useComingSoon();

    /**
     * The menu, in order. Built sections link to their page and stay current on
     * their sub-pages; sections still to be built open a "coming soon" note.
     */
    const sections: {
        label: string;
        icon: ReactNode;
        page?: { href: ReturnType<typeof adminHome>; isCurrent: boolean };
    }[] = [
        {
            label: t('Overview'),
            icon: <OverviewIcon />,
            page: { href: adminHome(), isCurrent: isCurrentUrl(adminHome()) },
        },
        {
            label: t('Users'),
            icon: <UsersIcon />,
            page: {
                href: usersIndex(),
                isCurrent: isCurrentOrParentUrl(usersIndex()),
            },
        },
        {
            label: t('Books'),
            icon: <BooksIcon />,
            page: {
                href: booksIndex(),
                isCurrent: isCurrentOrParentUrl(booksIndex()),
            },
        },
        {
            label: t('Loans'),
            icon: <LoansIcon />,
            page: {
                href: loansIndex(),
                isCurrent: isCurrentOrParentUrl(loansIndex()),
            },
        },
        {
            label: t('Reservations'),
            icon: <ReservationsIcon />,
            page: {
                href: reservationsIndex(),
                isCurrent: isCurrentOrParentUrl(reservationsIndex()),
            },
        },
        { label: t('Reports'), icon: <ReportsIcon /> },
    ];

    return (
        <aside
            aria-label={t('Admin navigation')}
            className="flex max-w-[264px] flex-[1_1_240px] flex-col gap-7 bg-admin-sidebar px-3.5 py-5 text-admin-sidebar-text"
        >
            <div className="px-2.5 py-1">
                <AdminBrand />
            </div>

            <nav className="flex flex-col gap-1">
                {sections.map((section) =>
                    section.page ? (
                        <Link
                            key={section.label}
                            href={section.page.href}
                            aria-current={
                                section.page.isCurrent ? 'page' : undefined
                            }
                            className={cn(
                                menuItemClassName,
                                'aria-[current=page]:bg-admin-sidebar-active aria-[current=page]:font-semibold aria-[current=page]:text-white aria-[current=page]:shadow-[inset_0_0_0_1px_var(--color-admin-sidebar-active-ring)]',
                            )}
                        >
                            {section.icon}
                            <span className="grow">{section.label}</span>
                        </Link>
                    ) : (
                        <button
                            key={section.label}
                            type="button"
                            onClick={comingSoon}
                            className={menuItemClassName}
                        >
                            {section.icon}
                            <span className="grow">{section.label}</span>
                        </button>
                    ),
                )}
            </nav>

            <div className="mt-auto flex flex-col gap-3">
                <LanguageSwitcher tone="admin" className="px-1" />
                <Link
                    href={home()}
                    className="flex min-h-11 items-center gap-2.5 rounded-lg px-3 text-sm text-admin-sidebar-muted no-underline hover:text-white"
                >
                    <BackIcon />
                    {t('View public site')}
                </Link>
                {auth.user && (
                    <div className="flex items-center gap-2.5 rounded-[10px] bg-admin-sidebar-raised p-3">
                        <span
                            aria-hidden="true"
                            className="flex size-9 shrink-0 items-center justify-center rounded-full bg-admin-accent text-[13px] font-bold text-admin-sidebar"
                        >
                            {`${auth.user.first_name?.charAt(0) ?? ''}${auth.user.last_name?.charAt(0) ?? ''}`.toUpperCase()}
                        </span>
                        <div className="min-w-0 grow">
                            <span className="block truncate text-sm font-semibold text-white">
                                {auth.user.full_name}
                            </span>
                            <span className="block text-xs text-admin-sidebar-muted">
                                {t('Administrator')}
                            </span>
                        </div>
                        <Link
                            href={logout()}
                            as="button"
                            aria-label={t('Sign out')}
                            title={t('Sign out')}
                            className="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-admin-sidebar-muted hover:bg-white/5 hover:text-white"
                        >
                            <SignOutIcon />
                        </Link>
                    </div>
                )}
            </div>
        </aside>
    );
}

function MenuIcon({ children }: { children: ReactNode }) {
    return (
        <svg
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
            className="shrink-0"
        >
            {children}
        </svg>
    );
}

function OverviewIcon() {
    return (
        <MenuIcon>
            <rect x="3" y="3" width="7" height="9" rx="1" />
            <rect x="14" y="3" width="7" height="5" rx="1" />
            <rect x="14" y="12" width="7" height="9" rx="1" />
            <rect x="3" y="16" width="7" height="5" rx="1" />
        </MenuIcon>
    );
}

function UsersIcon() {
    return (
        <MenuIcon>
            <circle cx="9" cy="8" r="3.5" />
            <path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5" />
            <path d="M16 4.6a3.5 3.5 0 0 1 0 6.8" />
            <path d="M18.5 14.8c1.6.8 2.6 2.5 3 5.2" />
        </MenuIcon>
    );
}

function BooksIcon() {
    return (
        <MenuIcon>
            <path d="M4 19.5V5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z" />
            <path d="M4 19.5A2 2 0 0 0 6 21.5h13" />
        </MenuIcon>
    );
}

function LoansIcon() {
    return (
        <MenuIcon>
            <path d="M3 7h13l-3-3" />
            <path d="M21 17H8l3 3" />
        </MenuIcon>
    );
}

function ReservationsIcon() {
    return (
        <MenuIcon>
            <path d="M6 3h12v18l-6-4-6 4z" />
        </MenuIcon>
    );
}

function ReportsIcon() {
    return (
        <MenuIcon>
            <path d="M4 20V10" />
            <path d="M10 20V4" />
            <path d="M16 20v-7" />
            <path d="M22 20H2" />
        </MenuIcon>
    );
}

function BackIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M15 18l-6-6 6-6" />
        </svg>
    );
}

function SignOutIcon() {
    return (
        <svg
            width="18"
            height="18"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3" />
            <path d="M10 17l-5-5 5-5" />
            <path d="M5 12h11" />
        </svg>
    );
}
