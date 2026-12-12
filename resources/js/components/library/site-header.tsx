import { Link, usePage } from '@inertiajs/react';
import { BookIcon } from '@/components/library/book-icon';
import { LanguageSwitcher } from '@/components/library/language-switcher';
import { ReservationPanel } from '@/components/library/reservation-panel';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslation } from '@/hooks/use-translation';
import { home, login, logout, profile } from '@/routes';

const pillClassName =
    'flex min-h-11 items-center gap-2.5 rounded-full border border-cream/30 pr-1.5 pl-3.5 font-semibold text-cream no-underline hover:bg-cream/8 hover:text-cream';

export function SiteHeader() {
    const { name, auth } = usePage().props;
    const { t } = useTranslation();

    return (
        <header className="bg-rust text-cream">
            <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-8 py-3.5">
                <Link
                    href={home()}
                    className="flex items-center gap-3 font-serif text-[22px] font-semibold text-cream no-underline hover:text-cream"
                >
                    <BookIcon />
                    {t(name)}
                </Link>
                <div className="flex items-center gap-3">
                    <LanguageSwitcher tone="dark" />
                    <ReservationPanel triggerClassName={pillClassName} />
                    {auth.user ? (
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                className={`${pillClassName} cursor-pointer`}
                            >
                                {t('My profile')}
                                <span
                                    aria-hidden="true"
                                    className="flex size-[34px] items-center justify-center rounded-full bg-honey text-sm font-bold text-ink"
                                >
                                    {initials(
                                        auth.user.first_name,
                                        auth.user.last_name,
                                    )}
                                </span>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="end"
                                className="min-w-48 border-line bg-paper text-ink"
                            >
                                <DropdownMenuLabel className="font-semibold">
                                    {auth.user.full_name}
                                </DropdownMenuLabel>
                                <DropdownMenuSeparator className="bg-line" />
                                <DropdownMenuItem asChild>
                                    <Link
                                        href={profile()}
                                        className="w-full cursor-pointer text-[15px] text-ink no-underline"
                                    >
                                        {t('My loans and reservations')}
                                    </Link>
                                </DropdownMenuItem>
                                <DropdownMenuItem asChild>
                                    <Link
                                        href={logout()}
                                        as="button"
                                        className="w-full cursor-pointer text-[15px]"
                                    >
                                        {t('Sign out')}
                                    </Link>
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    ) : (
                        <Link
                            href={login()}
                            className={`${pillClassName} pr-3.5`}
                        >
                            {t('Sign in')}
                        </Link>
                    )}
                </div>
            </div>
        </header>
    );
}

function initials(firstName: string | null, lastName: string | null): string {
    return `${firstName?.charAt(0) ?? ''}${lastName?.charAt(0) ?? ''}`.toUpperCase();
}
