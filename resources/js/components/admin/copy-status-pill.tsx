import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { CopyStatus } from '@/types';

const statusClassNames: Record<CopyStatus, string> = {
    free: 'bg-admin-success-soft text-admin-success',
    circulating: 'bg-admin-warning-soft text-admin-warning',
    lost: 'bg-admin-neutral-soft text-admin-neutral-text',
};

/** A copy's status as a coloured pill. */
export function CopyStatusPill({ status }: { status: CopyStatus }) {
    const { t } = useTranslation();
    const labels: Record<CopyStatus, string> = {
        free: t('On the shelf'),
        circulating: t('On loan'),
        lost: t('Lost'),
    };

    return (
        <span
            className={cn(
                'inline-block rounded-full px-[9px] py-[3px] text-xs font-semibold whitespace-nowrap',
                statusClassNames[status],
            )}
        >
            {labels[status]}
        </span>
    );
}
