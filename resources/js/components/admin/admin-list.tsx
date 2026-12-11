import type { ReactNode } from 'react';

/** A divided list inside an `AdminCard`. */
export function AdminList({ children }: { children: ReactNode }) {
    return <ul className="m-0 list-none p-0">{children}</ul>;
}

/** One row of an `AdminList`. */
export function AdminListItem({ children }: { children: ReactNode }) {
    return (
        <li className="flex items-center gap-3.5 border-b border-admin-border px-5 py-3 last:border-b-0">
            {children}
        </li>
    );
}

/** A row's main text with a muted line of details under it. */
export function AdminListText({
    primary,
    meta,
}: {
    primary: string;
    meta: string;
}) {
    return (
        <div className="flex min-w-0 grow flex-col gap-0.5">
            <span>{primary}</span>
            <span className="text-[13px] text-admin-text-muted">{meta}</span>
        </div>
    );
}
