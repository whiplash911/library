import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * A titled panel on an admin page, with an optional action (link or button)
 * on the right of its heading.
 */
export function AdminCard({
    title,
    action,
    className,
    children,
}: {
    title: string;
    action?: ReactNode;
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
            <div className="flex items-center justify-between gap-3 border-b border-admin-border px-5 py-4">
                <h2 className="m-0 text-[17px] font-semibold">{title}</h2>
                {action}
            </div>
            {children}
        </section>
    );
}

/** A column heading for tables inside an `AdminCard`. */
export function AdminTableHeading({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    return (
        <th
            scope="col"
            className={cn(
                'border-b border-admin-border bg-admin-surface-sunken px-5 py-3 text-xs font-semibold tracking-[0.04em] text-admin-text-muted uppercase',
                className,
            )}
        >
            {children}
        </th>
    );
}
