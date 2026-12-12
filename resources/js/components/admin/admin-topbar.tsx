import { Link } from '@inertiajs/react';
import { useComingSoon } from '@/hooks/use-coming-soon';
import { useTranslation } from '@/hooks/use-translation';
import { create as addBook } from '@/routes/admin/books';
import { create as registerUser } from '@/routes/admin/users';

const buttonClassName =
    'h-11 cursor-pointer rounded-lg px-4 text-[15px] whitespace-nowrap focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus';

export function AdminTopbar() {
    const { t } = useTranslation();
    const comingSoon = useComingSoon();

    return (
        <header className="flex flex-wrap items-center gap-4 border-b border-admin-border bg-admin-surface px-8 py-3.5">
            <form
                role="search"
                onSubmit={(event) => {
                    event.preventDefault();
                    comingSoon();
                }}
                className="relative max-w-[480px] flex-[1_1_320px]"
            >
                <label htmlFor="admin-search" className="sr-only">
                    {t('Search members, books or reservations')}
                </label>
                <svg
                    width="18"
                    height="18"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="#556274"
                    strokeWidth="2"
                    strokeLinecap="round"
                    aria-hidden="true"
                    className="absolute top-[13px] left-3.5"
                >
                    <circle cx="11" cy="11" r="7" />
                    <path d="M20 20l-4-4" />
                </svg>
                <input
                    id="admin-search"
                    type="search"
                    placeholder={t('Search members, books, reservations…')}
                    className="h-11 w-full rounded-lg border border-admin-field-border bg-admin-surface-sunken pr-3.5 pl-[42px] text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus"
                />
            </form>
            <div className="ml-auto flex flex-wrap gap-2.5">
                <Link
                    href={registerUser()}
                    className={`${buttonClassName} inline-flex items-center border border-admin-field-border bg-admin-surface font-medium text-admin-text no-underline hover:bg-admin-surface-sunken`}
                >
                    {t('Register member')}
                </Link>
                <Link
                    href={addBook()}
                    className={`${buttonClassName} inline-flex items-center border-0 bg-admin-primary font-semibold text-white no-underline hover:bg-admin-primary-hover`}
                >
                    {t('+ Add book')}
                </Link>
            </div>
        </header>
    );
}
