import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { ReservationStatus } from '@/types';

/**
 * The overview's to-do view of an open reservation: a pending one needs pulling
 * from the shelf, a ready one may expire today.
 */
export type ReservationTask = 'ready' | 'expires-today' | 'pull-from-shelf';

const pillClassName =
    'inline-block rounded-full px-[9px] py-[3px] text-xs font-semibold whitespace-nowrap';

const statusClassNames: Record<ReservationStatus, string> = {
    pending: 'bg-admin-warning-soft text-admin-warning',
    ready: 'bg-admin-primary-soft text-admin-primary-hover',
    completed: 'bg-admin-neutral-soft text-admin-neutral-text',
    cancelled: 'bg-admin-danger-soft text-admin-danger',
};

/** A reservation's status as a coloured pill. */
export function ReservationStatusPill({
    status,
    className,
}: {
    status: ReservationStatus;
    className?: string;
}) {
    const { t } = useTranslation();
    const labels: Record<ReservationStatus, string> = {
        pending: t('Pending'),
        ready: t('Ready for pick-up'),
        completed: t('Completed'),
        cancelled: t('Cancelled'),
    };

    return (
        <span
            className={cn(pillClassName, statusClassNames[status], className)}
        >
            {labels[status]}
        </span>
    );
}

/** What staff need to do next for an open reservation, as a coloured pill. */
export function ReservationTaskPill({
    task,
    shelf,
}: {
    task: ReservationTask;
    shelf: string | null;
}) {
    const { t } = useTranslation();
    const pills: Record<ReservationTask, { label: string; className: string }> =
        {
            ready: {
                label: shelf
                    ? t('Ready · shelf :shelf', { shelf })
                    : t('Ready'),
                className: statusClassNames.ready,
            },
            'expires-today': {
                label: t('Hold expires today'),
                className: 'bg-admin-warning-soft text-admin-warning',
            },
            'pull-from-shelf': {
                label: t('Pull from shelf'),
                className: 'bg-admin-neutral-soft text-admin-neutral-text',
            },
        };

    return (
        <span className={cn(pillClassName, pills[task].className)}>
            {pills[task].label}
        </span>
    );
}
