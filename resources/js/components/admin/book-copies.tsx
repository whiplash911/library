import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { toast } from 'sonner';
import { adminButtonClassNames } from '@/components/admin/admin-button-styles';
import { AdminTableHeading } from '@/components/admin/admin-card';
import { AdminConfirmDialog } from '@/components/admin/admin-confirm-dialog';
import { CopyStatusPill } from '@/components/admin/copy-status-pill';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import { lost, store } from '@/routes/admin/books/copies';
import { show as showLoan } from '@/routes/admin/loans';
import { show as showUser } from '@/routes/admin/users';
import type { AdminBookCopy } from '@/types';

/**
 * A book's copies on its edit page: every copy with its status, and actions
 * to add a copy or mark one as lost. Each action saves straight away and
 * keeps whatever is typed in the book's form.
 */
export function BookCopies({
    bookId,
    copies,
}: {
    bookId: number;
    copies: AdminBookCopy[];
}) {
    const { t, locale } = useTranslation();
    const [isAdding, setIsAdding] = useState(false);
    const [copyToLose, setCopyToLose] = useState<AdminBookCopy | null>(null);
    const [isMarkingLost, setIsMarkingLost] = useState(false);

    const count = (status: AdminBookCopy['status']) =>
        copies.filter((copy) => copy.status === status).length;
    const free = count('free');
    const loaned = count('circulating');
    const lostCount = count('lost');
    const total = free + loaned;

    // A `Y-m-d` day, shown as a calendar date whatever the browser's timezone.
    const formatDay = (value: string) =>
        new Intl.DateTimeFormat(locale, {
            dateStyle: 'medium',
            timeZone: 'UTC',
        }).format(new Date(`${value}T00:00:00Z`));

    const formatDate = (value: string | null) =>
        value
            ? new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(
                  new Date(value),
              )
            : '—';

    const showFirstError = (errors: Record<string, string>) => {
        const message = Object.values(errors)[0];

        if (message) {
            toast.error(message);
        }
    };

    const addCopy = () => {
        router.post(
            store.url(bookId),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsAdding(true),
                onFinish: () => setIsAdding(false),
                onError: showFirstError,
            },
        );
    };

    const markLost = () => {
        if (!copyToLose) {
            return;
        }

        router.put(
            lost.url({ book: bookId, copy: copyToLose.id }),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onStart: () => setIsMarkingLost(true),
                onFinish: () => {
                    setIsMarkingLost(false);
                    setCopyToLose(null);
                },
                onError: showFirstError,
            },
        );
    };

    return (
        <section
            aria-labelledby="book-copies-heading"
            className="min-w-0 overflow-hidden rounded-[10px] border border-admin-border bg-admin-surface"
        >
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-admin-border px-6 py-[18px]">
                <div>
                    <h2
                        id="book-copies-heading"
                        className="m-0 text-[17px] font-semibold"
                    >
                        {t('Copies')}
                    </h2>
                    <p className="mt-1 mb-0 text-sm text-admin-text-muted">
                        {total === 1
                            ? t('1 copy')
                            : t(':count copies', { count: total })}
                        {' · '}
                        {t(':free on the shelf, :loaned on loan, :lost lost.', {
                            free,
                            loaned,
                            lost: lostCount,
                        })}
                    </p>
                </div>
                <button
                    type="button"
                    onClick={addCopy}
                    disabled={isAdding}
                    className={cn(
                        adminButtonClassNames.primary,
                        'flex items-center gap-2',
                    )}
                >
                    {isAdding && <Spinner className="size-4" />}
                    {t('Add copy')}
                </button>
            </div>

            {copies.length === 0 ? (
                <p className="m-0 px-6 py-8 text-center text-admin-text-muted">
                    {t('This book has no copies yet.')}
                </p>
            ) : (
                <div className="overflow-x-auto">
                    <table className="w-full border-collapse text-left text-sm">
                        <thead>
                            <tr>
                                <AdminTableHeading>
                                    {t('Copy')}
                                </AdminTableHeading>
                                <AdminTableHeading>
                                    {t('Status')}
                                </AdminTableHeading>
                                <AdminTableHeading>
                                    {t('Borrower')}
                                </AdminTableHeading>
                                <AdminTableHeading>
                                    {t('Added on')}
                                </AdminTableHeading>
                                <AdminTableHeading>
                                    {t('Loan')}
                                </AdminTableHeading>
                                <AdminTableHeading className="text-right">
                                    <span className="sr-only">
                                        {t('Actions')}
                                    </span>
                                </AdminTableHeading>
                            </tr>
                        </thead>
                        <tbody>
                            {copies.map((copy) => {
                                return (
                                    <tr
                                        key={copy.id}
                                        className={cn(
                                            'border-b border-admin-border last:border-b-0',
                                            copy.status === 'lost' &&
                                                'text-admin-text-muted',
                                        )}
                                    >
                                        <td className="px-5 py-3 font-mono text-[13px]">
                                            #{copy.id}
                                        </td>
                                        <td className="px-5 py-3">
                                            <CopyStatusPill
                                                status={copy.status}
                                            />
                                        </td>
                                        <td className="px-5 py-3">
                                            {copy.borrower ? (
                                                <Link
                                                    href={showUser(
                                                        copy.borrower.id,
                                                    )}
                                                    className={
                                                        adminButtonClassNames.link
                                                    }
                                                >
                                                    {copy.borrower.full_name ??
                                                        t('Member #:id', {
                                                            id: copy.borrower
                                                                .id,
                                                        })}
                                                </Link>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                        <td className="px-5 py-3 whitespace-nowrap">
                                            {formatDate(copy.added_at)}
                                        </td>
                                        <td className="px-5 py-3">
                                            {copy.loan ? (
                                                <Link
                                                    href={showLoan(
                                                        copy.loan.id,
                                                    )}
                                                    className={
                                                        adminButtonClassNames.link
                                                    }
                                                >
                                                    {t('Loan #:id, due :date', {
                                                        id: copy.loan.id,
                                                        date: formatDay(
                                                            copy.loan.due_on,
                                                        ),
                                                    })}
                                                </Link>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                        <td className="px-5 py-3 text-right">
                                            {copy.status !== 'lost' && (
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setCopyToLose(copy)
                                                    }
                                                    aria-label={t(
                                                        'Mark copy #:id as lost',
                                                        { id: copy.id },
                                                    )}
                                                    className={cn(
                                                        adminButtonClassNames.danger,
                                                        'h-8 px-3 text-[13px]',
                                                    )}
                                                >
                                                    {t('Mark as lost')}
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}

            <AdminConfirmDialog
                open={copyToLose !== null}
                onOpenChange={(open) => !open && setCopyToLose(null)}
                title={t('Mark copy #:id as lost?', {
                    id: copyToLose?.id ?? '',
                })}
                description={t(
                    'It stays in the records but no longer counts towards the book’s copies. This can’t be undone.',
                )}
            >
                <div className="flex flex-wrap justify-end gap-2">
                    <button
                        type="button"
                        onClick={() => setCopyToLose(null)}
                        className={adminButtonClassNames.secondary}
                    >
                        {t('Keep it')}
                    </button>
                    <button
                        type="button"
                        onClick={markLost}
                        disabled={isMarkingLost}
                        className={cn(
                            adminButtonClassNames.dangerSolid,
                            'flex items-center gap-2',
                        )}
                    >
                        {isMarkingLost && <Spinner className="size-4" />}
                        {t('Mark as lost')}
                    </button>
                </div>
            </AdminConfirmDialog>
        </section>
    );
}
