import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { AdminTableHeading } from '@/components/admin/admin-card';
import { AdminPagination } from '@/components/admin/admin-pagination';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home as adminHome } from '@/routes/admin';
import { create, edit, index } from '@/routes/admin/books';
import type { AdminBook, AdminBookFilters, Paginated } from '@/types';

type BooksProps = {
    books: Paginated<AdminBook>;
    filters: AdminBookFilters;
};

const cellClassName = 'border-b border-admin-border px-5 py-3 align-middle';

/** Spine colours from the design, for books without a cover. */
const spineColours = [
    '#5C2E1A',
    '#8FA876',
    '#E9B44C',
    '#A4471F',
    '#D9C6AE',
    '#C8643A',
    '#3F1F11',
    '#F2C38B',
    '#6E7F57',
    '#2563A8',
];

/** Red with no free copy, amber with one, green with more (from the design). */
function availabilityColour(available: number): string {
    if (available === 0) {
        return 'text-admin-danger';
    }

    return available === 1 ? 'text-admin-warning' : 'text-admin-success';
}

function BookCover({ book }: { book: AdminBook }) {
    if (book.cover_url) {
        return (
            <img
                src={book.cover_url}
                alt=""
                className="h-10 w-7 shrink-0 rounded-[3px] bg-admin-page object-cover shadow-[inset_3px_0_0_rgba(0,0,0,0.15)]"
            />
        );
    }

    return (
        <span
            aria-hidden="true"
            className="h-10 w-7 shrink-0 rounded-[3px] shadow-[inset_3px_0_0_rgba(0,0,0,0.15)]"
            style={{
                backgroundColor: spineColours[book.id % spineColours.length],
            }}
        />
    );
}

export default function Books({ books, filters }: BooksProps) {
    const { t, locale, pageTitle } = useTranslation();
    const [search, setSearch] = useState(filters.search);

    // Search as staff type, once they pause.
    useEffect(() => {
        const query = search.trim();

        if (query === filters.search) {
            return;
        }

        const timer = window.setTimeout(
            () =>
                router.get(
                    index(),
                    { search: query || undefined },
                    {
                        preserveState: true,
                        preserveScroll: true,
                        replace: true,
                    },
                ),
            300,
        );

        return () => window.clearTimeout(timer);
    }, [search, filters.search]);

    const number = new Intl.NumberFormat(locale);
    const formatDate = (value: string | null) =>
        value
            ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(
                  new Date(value),
              )
            : '—';
    const { from, to, total } = books.meta;

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-5 px-8 pt-7 pb-12">
            <Head title={pageTitle(t('Books'))} />

            <div className="flex flex-wrap items-end justify-between gap-4">
                <div className="flex flex-col gap-1">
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
                        / {t('Books')}
                    </nav>
                    <h1 className="m-0 text-[28px] font-semibold">
                        {t('Books')}
                    </h1>
                    <p className="m-0 text-admin-text-muted">
                        {t(
                            'The library catalogue: titles, copies and availability.',
                        )}
                    </p>
                </div>
                <Link
                    href={create()}
                    className={cn(adminButtonClassNames.primary, 'h-11')}
                >
                    <svg
                        width="16"
                        height="16"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2.2"
                        strokeLinecap="round"
                        aria-hidden="true"
                    >
                        <path d="M12 5v14" />
                        <path d="M5 12h14" />
                    </svg>
                    {t('Add book')}
                </Link>
            </div>

            <section className="min-w-0 overflow-hidden rounded-[10px] border border-admin-border bg-admin-surface">
                <div className="border-b border-admin-border px-5 py-4">
                    <div className="relative max-w-[420px]">
                        <label htmlFor="book-search" className="sr-only">
                            {t('Search books by title, author or ISBN')}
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
                            id="book-search"
                            type="search"
                            value={search}
                            onChange={(event) => setSearch(event.target.value)}
                            placeholder={t('Search by title, author or ISBN…')}
                            className="h-11 w-full rounded-lg border border-admin-field-border bg-admin-surface-sunken pr-3.5 pl-[42px] text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus"
                        />
                    </div>
                </div>

                {books.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-1.5 px-5 py-10 text-center">
                        <p className="m-0 text-base font-semibold">
                            {filters.search
                                ? t('No books match your search')
                                : t('The catalogue is empty')}
                        </p>
                        <p className="m-0 text-sm text-admin-text-muted">
                            {filters.search
                                ? t('Check the spelling or ISBN, or')
                                : t('Start with')}{' '}
                            <Link href={create()}>{t('add a new book')}</Link>.
                        </p>
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full min-w-[860px] border-separate border-spacing-0 text-left text-sm">
                            <thead>
                                <tr>
                                    <AdminTableHeading className="w-[36%]">
                                        {t('Book')}
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[16%]">
                                        {t('ISBN')}
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[14%]">
                                        {t('Genre')}
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[15%]">
                                        {t('Copies')}
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[11%]">
                                        {t('Added')}
                                        <span aria-hidden="true"> ↓</span>
                                    </AdminTableHeading>
                                    <AdminTableHeading className="w-[8%] text-right">
                                        {t('Actions')}
                                    </AdminTableHeading>
                                </tr>
                            </thead>
                            <tbody>
                                {books.data.map((book) => {
                                    const authors = book.authors
                                        .map((author) => author.name)
                                        .join(', ');
                                    const share =
                                        book.copies_total > 0
                                            ? Math.round(
                                                  (book.copies_available /
                                                      book.copies_total) *
                                                      100,
                                              )
                                            : 0;
                                    const colour = availabilityColour(
                                        book.copies_available,
                                    );

                                    return (
                                        <tr
                                            key={book.id}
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
                                                    <BookCover book={book} />
                                                    <div className="flex min-w-0 flex-col gap-px">
                                                        <Link
                                                            href={edit(book.id)}
                                                            className="font-semibold text-admin-text no-underline hover:underline"
                                                        >
                                                            {book.title}
                                                        </Link>
                                                        <span className="text-[13px] text-admin-text-muted">
                                                            {[
                                                                authors,
                                                                book.published_year,
                                                            ]
                                                                .filter(Boolean)
                                                                .join(' · ')}
                                                        </span>
                                                    </div>
                                                </div>
                                            </th>
                                            <td
                                                className={cn(
                                                    cellClassName,
                                                    'font-mono text-[13px] whitespace-nowrap text-admin-neutral-text',
                                                )}
                                            >
                                                {book.isbn ?? '—'}
                                            </td>
                                            <td className={cellClassName}>
                                                {book.genres
                                                    .map((genre) =>
                                                        t(genre.name),
                                                    )
                                                    .join(', ') || '—'}
                                            </td>
                                            <td className={cellClassName}>
                                                <div className="flex flex-col gap-[5px]">
                                                    <span
                                                        className={cn(
                                                            'text-[13px] font-semibold whitespace-nowrap',
                                                            colour,
                                                        )}
                                                    >
                                                        {t(
                                                            ':available of :total available',
                                                            {
                                                                available:
                                                                    number.format(
                                                                        book.copies_available,
                                                                    ),
                                                                total: number.format(
                                                                    book.copies_total,
                                                                ),
                                                            },
                                                        )}
                                                    </span>
                                                    <span
                                                        aria-hidden="true"
                                                        className="block h-[5px] w-24 overflow-hidden rounded-full bg-admin-border"
                                                    >
                                                        <span
                                                            className={cn(
                                                                'block h-full rounded-full bg-current',
                                                                colour,
                                                            )}
                                                            style={{
                                                                width: `${share}%`,
                                                            }}
                                                        />
                                                    </span>
                                                </div>
                                            </td>
                                            <td
                                                className={cn(
                                                    cellClassName,
                                                    'whitespace-nowrap text-admin-neutral-text',
                                                )}
                                            >
                                                {formatDate(book.added_at)}
                                            </td>
                                            <td
                                                className={cn(
                                                    cellClassName,
                                                    'text-right',
                                                )}
                                            >
                                                <Link
                                                    href={edit(book.id)}
                                                    aria-label={t(
                                                        'View :title',
                                                        { title: book.title },
                                                    )}
                                                    className="font-semibold whitespace-nowrap text-admin-primary"
                                                >
                                                    {t('View →')}
                                                </Link>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>
                )}

                {books.data.length > 0 && (
                    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-admin-border px-5 py-3.5 text-sm text-admin-text-muted">
                        <span>
                            {t('Showing :from–:to of :total books', {
                                from: number.format(from ?? 0),
                                to: number.format(to ?? 0),
                                total: number.format(total),
                            })}
                        </span>
                        <AdminPagination paginator={books} />
                    </div>
                )}
            </section>
        </main>
    );
}
