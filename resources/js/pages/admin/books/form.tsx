import { Head, Link, useForm, useHttp, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { DragEvent, FormEvent, ReactNode } from 'react';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { AdminCombobox } from '@/components/admin/admin-combobox';
import type { ComboboxOption } from '@/components/admin/admin-combobox';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { home as adminHome } from '@/routes/admin';
import { index as authorsIndex } from '@/routes/admin/authors';
import { edit, index, store, update } from '@/routes/admin/books';
import type { AdminAuthor, AdminBook, AdminGenre, BookCredit } from '@/types';

type BookFormProps = {
    /** The book to change; null when adding one. */
    book: AdminBook | null;
    genres: AdminGenre[];
    languages: { value: string; label: string }[];
};

type BookFormData = {
    title: string;
    authors: BookCredit[];
    genres: BookCredit[];
    isbn: string;
    publisher: string;
    published_year: string;
    pages: string;
    language: string;
    description: string;
    cover: File | null;
    remove_cover: boolean;
    quantity: number;
};

const fieldClassName =
    'h-11 w-full rounded-lg border border-admin-field-border bg-admin-surface px-3.5 text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus aria-[invalid=true]:border-admin-danger aria-[invalid=true]:shadow-[0_0_0_3px_var(--color-admin-danger-soft)]';

const acceptedCovers = 'image/jpeg,image/png,image/webp';

/** A labelled field with its validation error underneath. */
function Field({
    id,
    label,
    error,
    className,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('flex flex-col gap-1.5', className)}>
            <label htmlFor={id} className="text-sm font-semibold">
                {label}
            </label>
            {children}
            {error && (
                <span
                    id={`${id}-error`}
                    className="text-[13px] text-admin-danger"
                >
                    {error}
                </span>
            )}
        </div>
    );
}

/** A white card with a heading, as in the add book design. */
function Card({
    title,
    description,
    className,
    children,
}: {
    title: string;
    description: string;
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
            <div className="border-b border-admin-border px-6 py-[18px]">
                <h2 className="m-0 text-[17px] font-semibold">{title}</h2>
                <p className="mt-1 mb-0 text-sm text-admin-text-muted">
                    {description}
                </p>
            </div>
            {children}
        </section>
    );
}

/** The first error for a list field or any of its items, e.g. `authors.0.name`. */
function listError(
    errors: Record<string, string | undefined>,
    field: string,
): string | undefined {
    return (
        errors[field] ??
        Object.entries(errors).find(([key]) => key.startsWith(`${field}.`))?.[1]
    );
}

function emptyForm(languages: BookFormProps['languages']): BookFormData {
    return {
        title: '',
        authors: [],
        genres: [],
        isbn: '',
        publisher: '',
        published_year: '',
        pages: '',
        language: languages[0]?.value ?? 'bg',
        description: '',
        cover: null,
        remove_cover: false,
        quantity: 1,
    };
}

function formFor(book: AdminBook): BookFormData {
    return {
        title: book.title,
        authors: book.authors.map(({ id, name }) => ({ id, name })),
        genres: book.genres.map(({ id, name }) => ({ id, name })),
        isbn: book.isbn ?? '',
        publisher: book.publisher ?? '',
        published_year: book.published_year?.toString() ?? '',
        pages: book.pages?.toString() ?? '',
        language: book.language,
        description: book.description ?? '',
        cover: null,
        remove_cover: false,
        quantity: 1,
    };
}

export default function BookForm({ book, genres, languages }: BookFormProps) {
    const { t, pageTitle } = useTranslation();
    const { flash } = usePage();
    const added = flash.book_added;
    const isNew = book === null;

    const form = useForm<BookFormData>(
        isNew ? emptyForm(languages) : formFor(book),
    );
    const { data, setData, errors, processing } = form;
    const allErrors = errors as Record<string, string | undefined>;
    const hasErrors = Object.keys(errors).length > 0;

    // The authors box searches the server as staff type.
    const authorSearch = useHttp();
    const [authorOptions, setAuthorOptions] = useState<AdminAuthor[]>([]);
    const [authorQuery, setAuthorQuery] = useState('');
    // Bumped after adding a book, so the boxes also clear what staff typed.
    const [resetCount, setResetCount] = useState(0);

    useEffect(() => {
        const timer = window.setTimeout(() => {
            authorSearch
                .get(authorsIndex.url({ query: { search: authorQuery } }))
                .then((response) =>
                    setAuthorOptions(
                        (response as { data: AdminAuthor[] }).data,
                    ),
                )
                .catch(() => setAuthorOptions([]));
        }, 250);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps -- search again only when the query changes.
    }, [authorQuery]);

    const genreOptions: ComboboxOption[] = useMemo(
        () =>
            genres.map((genre) => ({
                id: genre.id,
                name: genre.name,
                label: t(genre.name),
            })),
        [genres, t],
    );

    // The cover preview: a new file, else the current cover unless removed.
    const coverInput = useRef<HTMLInputElement>(null);
    const [isDragging, setIsDragging] = useState(false);
    const newCoverUrl = useMemo(
        () => (data.cover ? URL.createObjectURL(data.cover) : null),
        [data.cover],
    );

    useEffect(
        () => () => {
            if (newCoverUrl) {
                URL.revokeObjectURL(newCoverUrl);
            }
        },
        [newCoverUrl],
    );

    const coverUrl =
        newCoverUrl ?? (data.remove_cover ? null : (book?.cover_url ?? null));
    const coverName = data.cover?.name ?? t('Current cover');

    const pickCover = (file: File | undefined) => {
        if (file) {
            setData((current) => ({
                ...current,
                cover: file,
                remove_cover: false,
            }));
        }
    };

    const removeCover = () => {
        setData((current) => ({ ...current, cover: null, remove_cover: true }));

        if (coverInput.current) {
            coverInput.current.value = '';
        }
    };

    const dropCover = (event: DragEvent<HTMLLabelElement>) => {
        event.preventDefault();
        setIsDragging(false);
        pickCover(event.dataTransfer.files[0]);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (isNew) {
            form.post(store.url(), {
                preserveScroll: (page) =>
                    Object.keys(page.props.errors).length > 0,
                onSuccess: () => {
                    form.reset();
                    setAuthorQuery('');
                    setResetCount((count) => count + 1);
                },
            });

            return;
        }

        form.transform(({ quantity: _quantity, ...details }) => ({
            ...details,
            _method: 'put',
        }));
        form.post(update.url(book.id), {
            preserveScroll: true,
            onSuccess: () =>
                setData((current) => ({
                    ...current,
                    cover: null,
                    remove_cover: false,
                })),
        });
    };

    const heading = isNew ? t('Add book') : book.title;
    const copiesOnLoan = book ? book.copies_total - book.copies_available : 0;

    return (
        <main className="flex w-full max-w-[1200px] flex-col gap-5 px-8 pt-7 pb-12">
            <Head title={pageTitle(isNew ? t('Add book') : book.title)} />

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
                        {t('Books')}
                    </Link>{' '}
                    / {heading}
                </nav>
                <h1 className="m-0 text-[28px] font-semibold">{heading}</h1>
                <p className="m-0 text-admin-text-muted">
                    {isNew
                        ? t(
                              'Add a title to the catalogue and say how many copies the library holds.',
                          )
                        : t(
                              'Change the book’s details. Its copies stay as they are.',
                          )}
                </p>
            </div>

            {added && isNew && (
                <div
                    role="status"
                    className="flex flex-wrap items-start gap-3 rounded-[10px] border border-admin-success-border bg-admin-success-soft px-4 py-3.5 text-[#14532d]"
                >
                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        aria-hidden="true"
                        className="mt-px shrink-0 text-admin-success"
                    >
                        <circle cx="12" cy="12" r="9" />
                        <path d="M8 12.5l2.5 2.5L16 9.5" />
                    </svg>
                    <div className="flex grow flex-col gap-1">
                        <strong className="font-semibold">
                            {t('“:title” was added', { title: added.title })}
                        </strong>
                        <span className="text-sm">
                            {t(
                                'It is now in the catalogue and members can reserve it.',
                            )}
                        </span>
                    </div>
                    <div className="flex gap-4 text-sm font-semibold">
                        <Link
                            href={edit(added.id)}
                            className="whitespace-nowrap text-[#14532d]"
                        >
                            {t('View book')}
                        </Link>
                        <Link
                            href={index()}
                            className="whitespace-nowrap text-[#14532d]"
                        >
                            {t('Back to books')}
                        </Link>
                    </div>
                </div>
            )}

            {hasErrors && (
                <div
                    role="alert"
                    className="flex items-center gap-2.5 rounded-[10px] border border-admin-danger-border bg-admin-danger-soft px-4 py-3 text-sm text-admin-danger"
                >
                    <svg
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        strokeWidth="2"
                        strokeLinecap="round"
                        aria-hidden="true"
                        className="shrink-0"
                    >
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 7.5v5.5" />
                        <path d="M12 16.5h.01" />
                    </svg>
                    <span>
                        {t(
                            'Some fields need attention before the book can be saved.',
                        )}
                    </span>
                </div>
            )}

            <form
                onSubmit={submit}
                noValidate
                className="flex flex-wrap items-start gap-5"
            >
                <Card
                    title={t('Book details')}
                    description={t('Fields marked * are required.')}
                    className="flex-[2_1_520px]"
                >
                    <div className="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2">
                        <Field
                            id="book-title"
                            label={`${t('Title')} *`}
                            error={errors.title}
                            className="sm:col-span-2"
                        >
                            <input
                                id="book-title"
                                type="text"
                                value={data.title}
                                onChange={(event) =>
                                    setData('title', event.target.value)
                                }
                                aria-invalid={errors.title ? true : undefined}
                                aria-describedby={
                                    errors.title
                                        ? 'book-title-error'
                                        : undefined
                                }
                                className={fieldClassName}
                            />
                        </Field>

                        <div className="sm:col-span-2">
                            <AdminCombobox
                                key={resetCount}
                                label={t('Authors')}
                                required
                                value={data.authors}
                                onChange={(authors) =>
                                    setData('authors', authors)
                                }
                                options={authorOptions}
                                onQueryChange={setAuthorQuery}
                                loading={authorSearch.processing}
                                placeholder={t('Search authors…')}
                                morePlaceholder={t('Add another author…')}
                                toggleLabel={t('Show authors')}
                                removeLabel={(name) =>
                                    t('Remove :name', { name })
                                }
                                countText={(shown, query) =>
                                    query
                                        ? t('Matching authors')
                                        : t('Authors A–Z')
                                }
                                noMatchText={(query) =>
                                    t('No authors match “:query”.', { query })
                                }
                                createText={(query) =>
                                    t('Add “:query” as a new author', {
                                        query,
                                    })
                                }
                                hint={t(
                                    'Search the authors in the catalogue. You can choose more than one.',
                                )}
                                error={listError(allErrors, 'authors')}
                            />
                        </div>

                        <div className="sm:col-span-2">
                            <AdminCombobox
                                key={resetCount}
                                label={t('Genres')}
                                value={data.genres}
                                onChange={(chosen) => setData('genres', chosen)}
                                options={genreOptions}
                                filterLocally
                                labelOf={(genre) =>
                                    genre.id === null
                                        ? genre.name
                                        : t(genre.name)
                                }
                                placeholder={t('Search genres…')}
                                morePlaceholder={t('Add another genre…')}
                                toggleLabel={t('Show genres')}
                                removeLabel={(name) =>
                                    t('Remove :name', { name })
                                }
                                countText={(shown, query) =>
                                    query
                                        ? t(':shown of :total genres', {
                                              shown,
                                              total: genres.length,
                                          })
                                        : t(':total genres in the catalogue', {
                                              total: genres.length,
                                          })
                                }
                                noMatchText={(query) =>
                                    t('No genres match “:query”.', { query })
                                }
                                createText={(query) =>
                                    t('Add “:query” as a new genre', { query })
                                }
                                hint={t(
                                    'Choose one or more genres, or add a new one.',
                                )}
                                error={listError(allErrors, 'genres')}
                            />
                        </div>

                        <Field
                            id="book-isbn"
                            label={t('ISBN')}
                            error={errors.isbn}
                        >
                            <input
                                id="book-isbn"
                                type="text"
                                inputMode="numeric"
                                placeholder="978-…"
                                value={data.isbn}
                                onChange={(event) =>
                                    setData('isbn', event.target.value)
                                }
                                aria-invalid={errors.isbn ? true : undefined}
                                aria-describedby={
                                    errors.isbn ? 'book-isbn-error' : undefined
                                }
                                className={fieldClassName}
                            />
                        </Field>

                        <Field
                            id="book-publisher"
                            label={t('Publisher')}
                            error={errors.publisher}
                        >
                            <input
                                id="book-publisher"
                                type="text"
                                value={data.publisher}
                                onChange={(event) =>
                                    setData('publisher', event.target.value)
                                }
                                aria-invalid={
                                    errors.publisher ? true : undefined
                                }
                                className={fieldClassName}
                            />
                        </Field>

                        <div className="grid grid-cols-1 gap-5 sm:col-span-2 sm:grid-cols-3">
                            <Field
                                id="book-year"
                                label={t('Year published')}
                                error={errors.published_year}
                            >
                                <input
                                    id="book-year"
                                    type="number"
                                    placeholder={t('e.g. 1894')}
                                    value={data.published_year}
                                    onChange={(event) =>
                                        setData(
                                            'published_year',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={
                                        errors.published_year ? true : undefined
                                    }
                                    className={fieldClassName}
                                />
                            </Field>
                            <Field
                                id="book-pages"
                                label={t('Pages')}
                                error={errors.pages}
                            >
                                <input
                                    id="book-pages"
                                    type="number"
                                    min={1}
                                    value={data.pages}
                                    onChange={(event) =>
                                        setData('pages', event.target.value)
                                    }
                                    aria-invalid={
                                        errors.pages ? true : undefined
                                    }
                                    className={fieldClassName}
                                />
                            </Field>
                            <Field
                                id="book-language"
                                label={t('Language')}
                                error={errors.language}
                            >
                                <select
                                    id="book-language"
                                    value={data.language}
                                    onChange={(event) =>
                                        setData('language', event.target.value)
                                    }
                                    aria-invalid={
                                        errors.language ? true : undefined
                                    }
                                    className={fieldClassName}
                                >
                                    {languages.map((language) => (
                                        <option
                                            key={language.value}
                                            value={language.value}
                                        >
                                            {language.label}
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        </div>

                        <Field
                            id="book-description"
                            label={t('Description')}
                            error={errors.description}
                            className="sm:col-span-2"
                        >
                            <textarea
                                id="book-description"
                                rows={4}
                                placeholder={t(
                                    'A short summary members will see in the catalogue',
                                )}
                                value={data.description}
                                onChange={(event) =>
                                    setData('description', event.target.value)
                                }
                                aria-invalid={
                                    errors.description ? true : undefined
                                }
                                className="w-full resize-y rounded-lg border border-admin-field-border bg-admin-surface px-3.5 py-3 text-[15px] leading-normal text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus aria-[invalid=true]:border-admin-danger"
                            />
                        </Field>
                    </div>
                </Card>

                <div className="flex min-w-0 flex-[1_1_300px] flex-col gap-5">
                    <Card
                        title={t('Cover image')}
                        description={t('JPG, PNG or WebP, up to 5 MB.')}
                    >
                        <div className="p-5">
                            {coverUrl ? (
                                <div className="flex items-start gap-4">
                                    <img
                                        src={coverUrl}
                                        alt={t('Cover preview')}
                                        className="aspect-[2/3] w-[120px] rounded border border-admin-border bg-admin-page object-cover"
                                    />
                                    <div className="flex min-w-0 flex-col gap-2.5">
                                        <span className="text-sm font-medium break-all">
                                            {coverName}
                                        </span>
                                        <label
                                            className={cn(
                                                adminButtonClassNames.secondary,
                                                'relative focus-within:outline-3 focus-within:outline-admin-focus',
                                            )}
                                        >
                                            {t('Replace')}
                                            <input
                                                ref={coverInput}
                                                type="file"
                                                accept={acceptedCovers}
                                                onChange={(event) =>
                                                    pickCover(
                                                        event.target.files?.[0],
                                                    )
                                                }
                                                className="absolute size-px opacity-0"
                                            />
                                        </label>
                                        <button
                                            type="button"
                                            onClick={removeCover}
                                            className={cn(
                                                adminButtonClassNames.danger,
                                                'font-medium',
                                            )}
                                        >
                                            {t('Remove')}
                                        </button>
                                    </div>
                                </div>
                            ) : (
                                <label
                                    onDragOver={(event) => {
                                        event.preventDefault();
                                        setIsDragging(true);
                                    }}
                                    onDragLeave={() => setIsDragging(false)}
                                    onDrop={dropCover}
                                    className={cn(
                                        'relative flex cursor-pointer flex-col items-center gap-2 rounded-[10px] border-2 border-dashed px-5 py-8 text-center focus-within:outline-3 focus-within:outline-admin-focus',
                                        isDragging
                                            ? 'border-admin-primary bg-admin-primary-soft'
                                            : 'border-admin-field-border bg-admin-surface-sunken',
                                    )}
                                >
                                    <svg
                                        width="32"
                                        height="32"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="1.6"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        aria-hidden="true"
                                        className="text-admin-primary"
                                    >
                                        <rect
                                            x="3"
                                            y="3"
                                            width="18"
                                            height="18"
                                            rx="2"
                                        />
                                        <circle cx="9" cy="9" r="2" />
                                        <path d="M21 15l-5-5L5 21" />
                                    </svg>
                                    <span className="font-semibold text-admin-text">
                                        {t('Drag a cover image here')}
                                    </span>
                                    <span className="text-sm text-admin-text-muted">
                                        {t('or')}{' '}
                                        <span className="font-semibold text-admin-primary underline">
                                            {t('browse your files')}
                                        </span>
                                    </span>
                                    <input
                                        ref={coverInput}
                                        type="file"
                                        accept={acceptedCovers}
                                        onChange={(event) =>
                                            pickCover(event.target.files?.[0])
                                        }
                                        className="absolute size-px opacity-0"
                                    />
                                </label>
                            )}
                            {errors.cover && (
                                <p className="mt-2.5 mb-0 text-[13px] text-admin-danger">
                                    {errors.cover}
                                </p>
                            )}
                        </div>
                    </Card>

                    <Card
                        title={t('Copies')}
                        description={t('Each copy can be loaned on its own.')}
                    >
                        <div className="flex flex-col gap-1.5 p-5">
                            {isNew ? (
                                <>
                                    <label
                                        htmlFor="book-quantity"
                                        className="text-sm font-semibold"
                                    >
                                        {t('Number of copies')} *
                                    </label>
                                    <div className="flex w-40 items-stretch">
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData(
                                                    'quantity',
                                                    Math.max(
                                                        1,
                                                        data.quantity - 1,
                                                    ),
                                                )
                                            }
                                            aria-label={t('Remove one copy')}
                                            className="size-11 cursor-pointer rounded-l-lg border border-admin-field-border bg-admin-surface-sunken text-xl text-admin-text hover:bg-admin-neutral-soft"
                                        >
                                            −
                                        </button>
                                        <input
                                            id="book-quantity"
                                            type="number"
                                            min={1}
                                            max={99}
                                            value={data.quantity}
                                            onChange={(event) =>
                                                setData(
                                                    'quantity',
                                                    Number(event.target.value),
                                                )
                                            }
                                            aria-invalid={
                                                errors.quantity
                                                    ? true
                                                    : undefined
                                            }
                                            aria-describedby={
                                                errors.quantity
                                                    ? 'book-quantity-error'
                                                    : undefined
                                            }
                                            className="h-11 w-[72px] [appearance:textfield] border-x-0 border-y border-admin-field-border text-center font-semibold text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus aria-[invalid=true]:border-admin-danger [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                        />
                                        <button
                                            type="button"
                                            onClick={() =>
                                                setData(
                                                    'quantity',
                                                    Math.min(
                                                        99,
                                                        data.quantity + 1,
                                                    ),
                                                )
                                            }
                                            aria-label={t('Add one copy')}
                                            className="size-11 cursor-pointer rounded-r-lg border border-admin-field-border bg-admin-surface-sunken text-xl text-admin-text hover:bg-admin-neutral-soft"
                                        >
                                            +
                                        </button>
                                    </div>
                                    {errors.quantity && (
                                        <span
                                            id="book-quantity-error"
                                            className="text-[13px] text-admin-danger"
                                        >
                                            {errors.quantity}
                                        </span>
                                    )}
                                </>
                            ) : (
                                <>
                                    <p className="m-0 font-semibold">
                                        {book.copies_total === 1
                                            ? t('1 copy')
                                            : t(':count copies', {
                                                  count: book.copies_total,
                                              })}
                                    </p>
                                    <p className="m-0 text-sm text-admin-text-muted">
                                        {t(
                                            ':free on the shelf, :loaned on loan.',
                                            {
                                                free: book.copies_available,
                                                loaned: copiesOnLoan,
                                            },
                                        )}
                                    </p>
                                </>
                            )}
                        </div>
                    </Card>
                </div>

                <div className="flex flex-[1_1_100%] flex-wrap justify-end gap-3 pt-1">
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
                        {processing
                            ? t('Saving…')
                            : isNew
                              ? t('Save book')
                              : t('Save changes')}
                    </button>
                </div>
            </form>
        </main>
    );
}
