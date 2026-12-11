import { Link } from '@inertiajs/react';
import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types';

const pageClassName =
    'inline-flex h-9 min-w-9 items-center justify-center rounded-lg border border-admin-field-border bg-admin-surface px-3 text-sm text-admin-text no-underline hover:bg-admin-surface-sunken focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus';
const currentClassName =
    'border-admin-primary bg-admin-primary font-semibold text-white hover:bg-admin-primary';
const disabledClassName =
    'cursor-default border-admin-border bg-admin-surface-sunken text-admin-text-muted/60 hover:bg-admin-surface-sunken';

/**
 * Previous, numbered pages and Next for a paginated list. The page numbers
 * come from the paginator, so long lists show gaps ("…") around the current page.
 */
export function AdminPagination({
    paginator,
}: {
    paginator: Pick<Paginated<unknown>, 'links' | 'meta'>;
}) {
    const { t } = useTranslation();

    if (paginator.meta.last_page <= 1) {
        return null;
    }

    // The first and last entries are the paginator's own Previous and Next.
    const pages = paginator.meta.links.slice(1, -1);
    const step = (label: string, url: string | null) =>
        url ? (
            <Link href={url} preserveScroll className={pageClassName}>
                {label}
            </Link>
        ) : (
            <span
                aria-disabled="true"
                className={cn(pageClassName, disabledClassName)}
            >
                {label}
            </span>
        );

    return (
        <nav aria-label={t('Pagination')} className="flex flex-wrap gap-1.5">
            {step(t('Previous'), paginator.links.prev)}
            {pages.map((page, index) =>
                page.url === null ? (
                    <span
                        key={`gap-${index}`}
                        className="inline-flex h-9 items-center px-1 text-admin-text-muted"
                    >
                        …
                    </span>
                ) : (
                    <Link
                        key={page.label}
                        href={page.url}
                        preserveScroll
                        aria-current={page.active ? 'page' : undefined}
                        className={cn(
                            pageClassName,
                            page.active && currentClassName,
                        )}
                    >
                        {page.label}
                    </Link>
                ),
            )}
            {step(t('Next'), paginator.links.next)}
        </nav>
    );
}
