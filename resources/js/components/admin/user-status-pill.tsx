import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { UserStatus } from '@/types';

const statusClassNames: Record<UserStatus, string> = {
    active: 'bg-admin-success-soft text-admin-success',
    pending: 'bg-admin-warning-soft text-admin-warning',
    suspended: 'bg-admin-danger-soft text-admin-danger',
};

/** An account's status as a coloured pill with a dot. */
export function UserStatusPill({
    status,
    className,
}: {
    status: UserStatus;
    className?: string;
}) {
    const { t } = useTranslation();
    const labels: Record<UserStatus, string> = {
        active: t('Active'),
        pending: t('Pending verification'),
        suspended: t('Suspended'),
    };

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full px-2.5 py-[3px] text-xs font-semibold whitespace-nowrap before:size-1.5 before:rounded-full before:bg-current',
                statusClassNames[status],
                className,
            )}
        >
            {labels[status]}
        </span>
    );
}
