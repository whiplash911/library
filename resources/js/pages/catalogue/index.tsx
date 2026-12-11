import { Head, InfiniteScroll, router } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { BookCard } from '@/components/library/book-card';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home } from '@/routes';
import type {
    CatalogueBook,
    CatalogueFilters,
    CatalogueOptions,
    FilterOption,
} from '@/types';

type CatalogueProps = {
    /** The pages loaded so far; "Show more books" appends the next one. */
    books: { data: CatalogueBook[] };
    /** Number of books matching the filters, across all pages. */
    total: number;
    filters: CatalogueFilters;
    options: CatalogueOptions;
};

const selectClassName =
    'h-[42px] rounded-[10px] border border-field-border bg-paper px-2.5 text-base text-ink focus:outline-3 focus:outline-offset-1 focus:outline-apricot';

export default function Catalogue({
    books,
    total,
    filters,
    options,
}: CatalogueProps) {
    const { t, locale, pageTitle } = useTranslation();

    const applyFilters = (changes: Partial<CatalogueFilters>) => {
        const next = { ...filters, ...changes };

        router.get(
            home(),
            {
                q: next.q || undefined,
                genre: next.genre ?? undefined,
                format: next.format ?? undefined,
                language: next.language ?? undefined,
                added: next.added ?? undefined,
                available: next.available ? 1 : undefined,
                sort: next.sort === 'newest' ? undefined : next.sort,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const isBrowsingNewest =
        !filters.q &&
        !filters.genre &&
        !filters.format &&
        !filters.language &&
        !filters.added &&
        !filters.available;
    const selectedGenre = options.genres.find(
        (genre) => genre.value === filters.genre,
    );
    const heading = isBrowsingNewest
        ? t('Newest additions')
        : (selectedGenre?.label ?? t('Matching books'));
    const sortLabel =
        options.sorts.find((sort) => sort.value === filters.sort)?.label ?? '';

    return (
        <>
            <Head title={pageTitle(t('Catalogue'))} />

            <section className="px-8 pt-9 pb-8 sm:pt-14">
                <div className="mx-auto flex max-w-7xl flex-col gap-[22px]">
                    <div>
                        <h1 className="m-0 font-serif text-[38px] leading-[1.08] font-semibold sm:text-[52px]">
                            {t('New on our shelves')}
                        </h1>
                        <p className="mt-2.5 mb-0 max-w-[760px] text-[19px] leading-normal text-ink-muted">
                            {t(
                                'The latest books added to the catalogue. Reserve one online and pick it up at the front desk.',
                            )}
                        </p>
                    </div>
                    <form
                        role="search"
                        onSubmit={(event) => {
                            event.preventDefault();
                            const query = new FormData(event.currentTarget).get(
                                'q',
                            );
                            applyFilters({
                                q:
                                    typeof query === 'string'
                                        ? query.trim()
                                        : '',
                            });
                        }}
                        className="flex max-w-[900px] flex-wrap gap-3"
                    >
                        <label htmlFor="q" className="sr-only">
                            {t('Search the catalogue')}
                        </label>
                        <div className="relative flex-[1_1_380px]">
                            <SearchIcon />
                            <input
                                id="q"
                                name="q"
                                type="search"
                                defaultValue={filters.q}
                                placeholder={t(
                                    'Search by title, author or ISBN',
                                )}
                                className="h-14 w-full rounded-xl border border-field-border bg-paper pr-[18px] pl-[50px] text-[17px] text-ink focus:outline-3 focus:outline-offset-1 focus:outline-apricot"
                            />
                        </div>
                        <button
                            type="submit"
                            className="h-14 cursor-pointer rounded-xl border-0 bg-terracotta px-[30px] text-[17px] font-semibold text-white hover:bg-terracotta-dark focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot"
                        >
                            {t('Search')}
                        </button>
                    </form>
                </div>
            </section>

            <section aria-label={t('Filters')} className="px-8">
                <div className="mx-auto flex max-w-7xl flex-col gap-4 border-y border-line py-[18px]">
                    <div
                        role="group"
                        aria-label={t('Genre')}
                        className="flex flex-wrap gap-2"
                    >
                        {[
                            { value: null, label: t('All') },
                            ...options.genres,
                        ].map((genre) => (
                            <GenreChip
                                key={genre.value ?? 'all'}
                                isSelected={filters.genre === genre.value}
                                onClick={() =>
                                    applyFilters({ genre: genre.value })
                                }
                            >
                                {genre.label}
                            </GenreChip>
                        ))}
                    </div>
                    <div className="flex flex-wrap items-center gap-x-5 gap-y-3">
                        <FilterSelect
                            label={t('Format')}
                            emptyLabel={t('All formats')}
                            value={filters.format}
                            options={options.formats}
                            onChange={(format) => applyFilters({ format })}
                        />
                        <FilterSelect
                            label={t('Language')}
                            emptyLabel={t('Any language')}
                            value={filters.language}
                            options={options.languages}
                            onChange={(language) => applyFilters({ language })}
                        />
                        <FilterSelect
                            label={t('Added')}
                            emptyLabel={t('Any time')}
                            value={filters.added}
                            options={options.added}
                            onChange={(added) => applyFilters({ added })}
                        />
                        <label className="flex min-h-11 items-center gap-2.5 text-[15px] text-ink">
                            <input
                                type="checkbox"
                                checked={filters.available}
                                onChange={(event) =>
                                    applyFilters({
                                        available: event.target.checked,
                                    })
                                }
                                className="m-0 size-5 accent-terracotta"
                            />
                            {t('On the shelf now')}
                        </label>
                        <FilterSelect
                            label={t('Sort')}
                            value={filters.sort}
                            options={options.sorts}
                            onChange={(sort) =>
                                applyFilters({ sort: sort ?? 'newest' })
                            }
                            className="sm:ml-auto"
                        />
                    </div>
                </div>
            </section>

            <main className="mx-auto flex max-w-7xl flex-col gap-[22px] px-8 pt-7 pb-14">
                <div className="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 className="m-0 font-serif text-[28px] font-semibold">
                        {heading}
                    </h2>
                    <span className="text-[15px] text-ink-muted">
                        {total === 1
                            ? t('1 book')
                            : t(':count books', {
                                  count: new Intl.NumberFormat(locale).format(
                                      total,
                                  ),
                              })}
                        {' · '}
                        {sortLabel.charAt(0).toLowerCase() + sortLabel.slice(1)}
                    </span>
                </div>

                {total === 0 ? (
                    <div className="rounded-[14px] border border-dashed border-field-border bg-paper p-10 text-center">
                        <p className="m-0 mb-2 font-serif text-[22px] font-semibold">
                            {t('No books match these filters')}
                        </p>
                        <p className="m-0 text-[15px] text-ink-muted">
                            {t(
                                'Try another genre or include books that are on loan.',
                            )}
                        </p>
                    </div>
                ) : (
                    <InfiniteScroll
                        // Start over for new filters: the component keeps track of
                        // the pages it loaded, which belong to the previous results.
                        key={JSON.stringify(filters)}
                        data="books"
                        manual
                        onlyNext
                        preserveUrl
                        className="flex flex-col gap-[22px]"
                        next={({ fetch, loading, hasMore }) =>
                            hasMore && (
                                <button
                                    type="button"
                                    onClick={fetch}
                                    disabled={loading}
                                    className="mt-3 h-12 cursor-pointer self-center rounded-[10px] border border-terracotta bg-transparent px-7 text-base font-semibold text-terracotta hover:bg-sand focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot disabled:cursor-wait"
                                >
                                    {loading
                                        ? t('Loading…')
                                        : t('Show more books')}
                                </button>
                            )
                        }
                    >
                        <div className="grid grid-cols-[repeat(auto-fill,minmax(180px,1fr))] gap-x-5 gap-y-7">
                            {books.data.map((book) => (
                                <BookCard key={book.id} book={book} />
                            ))}
                        </div>
                    </InfiniteScroll>
                )}
            </main>
        </>
    );
}

function GenreChip({
    isSelected,
    onClick,
    children,
}: {
    isSelected: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            aria-pressed={isSelected}
            onClick={onClick}
            className={cn(
                'min-h-11 cursor-pointer rounded-full border px-[18px] text-[15px] font-semibold focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-apricot',
                isSelected
                    ? 'border-rust bg-rust text-cream'
                    : 'border-field-border bg-paper text-ink hover:border-terracotta',
            )}
        >
            {children}
        </button>
    );
}

function FilterSelect({
    label,
    emptyLabel,
    value,
    options,
    onChange,
    className,
}: {
    label: string;
    emptyLabel?: string;
    value: string | null;
    options: FilterOption[];
    onChange: (value: string | null) => void;
    className?: string;
}) {
    return (
        <label
            className={cn(
                'flex items-center gap-2 text-[15px] text-ink-muted',
                className,
            )}
        >
            {label}
            <select
                value={value ?? ''}
                onChange={(event) => onChange(event.target.value || null)}
                className={selectClassName}
            >
                {emptyLabel && <option value="">{emptyLabel}</option>}
                {options.map((option) => (
                    <option key={option.value} value={option.value}>
                        {option.label}
                    </option>
                ))}
            </select>
        </label>
    );
}

function SearchIcon() {
    return (
        <svg
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="#6B5545"
            strokeWidth="2"
            strokeLinecap="round"
            aria-hidden="true"
            className="absolute top-[18px] left-[18px]"
        >
            <circle cx="11" cy="11" r="7" />
            <path d="M20 20l-4-4" />
        </svg>
    );
}
