import { Head, Link, useForm, useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { AdminCombobox } from '@/components/admin/admin-combobox';
import type { ComboboxOption } from '@/components/admin/admin-combobox';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home as adminHome } from '@/routes/admin';
import {
    books as booksLookup,
    index,
    members as membersLookup,
    store,
} from '@/routes/admin/loans';
import type { BookCredit, LendableBook, LoanMemberOption } from '@/types';

type NewLoanProps = {
    /** `Y-m-d`: a month from today. */
    defaultDueOn: string;
    minDueOn: string;
    maxDueOn: string;
    maxBooks: number;
};

type NewLoanForm = {
    member: BookCredit[];
    books: BookCredit[];
    due_on: string;
};

/**
 * Search the server as staff type, once they pause.
 */
function useLookup<T>(url: (search: string) => string) {
    const http = useHttp();
    const [query, setQuery] = useState('');
    const [results, setResults] = useState<T[]>([]);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            http.get(url(query))
                .then((response) =>
                    setResults((response as { data: T[] }).data),
                )
                .catch(() => setResults([]));
        }, 250);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps -- search again only when the query changes.
    }, [query]);

    return { setQuery, results, loading: http.processing };
}

/** The first error for a list field or any of its items, e.g. `book_ids.0`. */
function listError(
    errors: Record<string, string | undefined>,
    field: string,
): string | undefined {
    return (
        errors[field] ??
        Object.entries(errors).find(([key]) => key.startsWith(`${field}.`))?.[1]
    );
}

export default function NewLoan({
    defaultDueOn,
    minDueOn,
    maxDueOn,
    maxBooks,
}: NewLoanProps) {
    const { t, locale, pageTitle } = useTranslation();
    const form = useForm<NewLoanForm>({
        member: [],
        books: [],
        due_on: defaultDueOn,
    });
    const { data, setData, errors, processing } = form;

    const members = useLookup<LoanMemberOption>((search) =>
        membersLookup.url({ query: { search } }),
    );
    const books = useLookup<LendableBook>((search) =>
        booksLookup.url({ query: { search } }),
    );

    const memberOptions: ComboboxOption[] = members.results.map((member) => ({
        id: member.id,
        name: member.full_name ?? member.email,
        description: [member.email, member.card_number]
            .filter(Boolean)
            .join(' · '),
    }));
    const bookOptions: ComboboxOption[] = books.results.map((book) => ({
        id: book.id,
        name: book.title,
        description: [
            book.authors.join(', '),
            t(':count on the shelf', { count: book.copies_available }),
        ]
            .filter(Boolean)
            .join(' · '),
    }));

    const allErrors = errors as Record<string, string | undefined>;
    const memberError = allErrors.member_id;
    const booksError = listError(allErrors, 'book_ids');

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((current) => ({
            member_id: current.member[0]?.id ?? null,
            book_ids: current.books.map((book) => book.id),
            due_on: current.due_on,
        }));
        form.post(store.url(), { preserveScroll: true });
    };

    const formatDay = (value: string) =>
        new Intl.DateTimeFormat(locale, {
            dateStyle: 'long',
            timeZone: 'UTC',
        }).format(new Date(`${value}T00:00:00Z`));

    return (
        <main className="flex w-full max-w-[880px] flex-col gap-5 px-8 pt-7 pb-12">
            <Head title={pageTitle(t('New loan'))} />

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
                    / {t('New loan')}
                </nav>
                <h1 className="m-0 text-[28px] font-semibold">
                    {t('New loan')}
                </h1>
                <p className="m-0 text-admin-text-muted">
                    {t(
                        'Lend books to a member at the desk. One copy of each book goes out with them.',
                    )}
                </p>
            </div>

            <form
                onSubmit={submit}
                noValidate
                className="overflow-visible rounded-[10px] border border-admin-border bg-admin-surface"
            >
                <div className="flex flex-col gap-6 p-6">
                    <AdminCombobox
                        label={t('Member')}
                        required
                        single
                        value={data.member}
                        onChange={(value) => setData('member', value)}
                        options={memberOptions}
                        onQueryChange={members.setQuery}
                        loading={members.loading}
                        placeholder={t('Search by name, email or card number…')}
                        morePlaceholder={t('Choose another member…')}
                        toggleLabel={t('Show the members')}
                        removeLabel={(name) => t('Remove :name', { name })}
                        countText={(shown, query) =>
                            query === ''
                                ? t('Members')
                                : t(':count matches', { count: shown })
                        }
                        noMatchText={(query) =>
                            t('No member matches “:query”.', { query })
                        }
                        hint={t(
                            'Only registered members who can log in can borrow books.',
                        )}
                        error={memberError}
                    />

                    <AdminCombobox
                        label={t('Books')}
                        required
                        maxItems={maxBooks}
                        value={data.books}
                        onChange={(value) => setData('books', value)}
                        options={bookOptions}
                        onQueryChange={books.setQuery}
                        loading={books.loading}
                        placeholder={t('Search by title, author or ISBN…')}
                        morePlaceholder={t('Add another book…')}
                        toggleLabel={t('Show the books')}
                        removeLabel={(name) => t('Remove :name', { name })}
                        countText={(shown, query) =>
                            query === ''
                                ? t('Books on the shelf')
                                : t(':count matches', { count: shown })
                        }
                        noMatchText={(query) =>
                            t('No book on the shelf matches “:query”.', {
                                query,
                            })
                        }
                        hint={t(
                            'Up to :max books. Only books with a copy on the shelf are listed.',
                            { max: maxBooks },
                        )}
                        error={booksError}
                    />

                    <div className="flex flex-col gap-1.5">
                        <label
                            htmlFor="loan-due-on"
                            className="text-sm font-semibold"
                        >
                            {t('Return date')} *
                        </label>
                        <input
                            id="loan-due-on"
                            type="date"
                            value={data.due_on}
                            min={minDueOn}
                            max={maxDueOn}
                            onChange={(event) =>
                                setData('due_on', event.target.value)
                            }
                            aria-invalid={errors.due_on ? true : undefined}
                            aria-describedby="loan-due-on-message"
                            className="h-11 w-56 rounded-lg border border-admin-field-border bg-admin-surface px-3.5 text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus aria-[invalid=true]:border-admin-danger"
                        />
                        <span
                            id="loan-due-on-message"
                            className={cn(
                                'text-[13px]',
                                errors.due_on
                                    ? 'text-admin-danger'
                                    : 'text-admin-text-muted',
                            )}
                        >
                            {errors.due_on ??
                                (data.due_on === defaultDueOn
                                    ? t('A month from today, on :date', {
                                          date: formatDay(defaultDueOn),
                                      })
                                    : t('Due back on :date', {
                                          date: data.due_on
                                              ? formatDay(data.due_on)
                                              : '—',
                                      }))}
                        </span>
                    </div>
                </div>

                <div className="flex flex-wrap justify-end gap-3 border-t border-admin-border px-6 py-4">
                    <Link
                        href={index()}
                        className="flex h-11 items-center rounded-lg px-4 font-medium text-admin-text no-underline hover:bg-admin-neutral-soft"
                    >
                        {t('Cancel')}
                    </Link>
                    <button
                        type="submit"
                        disabled={processing}
                        className={cn(
                            adminButtonClassNames.primary,
                            'h-11 px-[22px] text-[15px]',
                        )}
                    >
                        {processing ? t('Saving…') : t('Lend books')}
                    </button>
                </div>
            </form>
        </main>
    );
}
