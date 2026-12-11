import { cn } from '@/lib/utils';

/**
 * A headline figure on an admin page: a label, a big value and a short note.
 * `isAlert` turns it red for figures that need attention.
 */
export function AdminStatCard({
    label,
    value,
    note,
    noteClassName,
    isAlert = false,
}: {
    label: string;
    value: string;
    note: string;
    noteClassName?: string;
    isAlert?: boolean;
}) {
    return (
        <div
            className={cn(
                'flex flex-col gap-1.5 rounded-[10px] border bg-admin-surface p-[18px]',
                isAlert ? 'border-admin-danger-border' : 'border-admin-border',
            )}
        >
            <span
                className={cn(
                    'text-[13px] font-medium',
                    isAlert ? 'text-admin-danger' : 'text-admin-text-muted',
                )}
            >
                {label}
            </span>
            <span
                className={cn(
                    'text-[30px] leading-[1.1] font-semibold',
                    isAlert && 'text-admin-danger',
                )}
            >
                {value}
            </span>
            <span
                className={cn(
                    'text-[13px] text-admin-text-muted',
                    noteClassName,
                )}
            >
                {note}
            </span>
        </div>
    );
}
