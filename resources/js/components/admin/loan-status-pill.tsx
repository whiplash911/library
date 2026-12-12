import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { LoanItemStatus, LoanStatus } from '@/types';

const pillClassName =
    'inline-block rounded-full px-[9px] py-[3px] text-xs font-semibold whitespace-nowrap';

const statusClassNames: Record<LoanStatus | LoanItemStatus, string> = {
    on_loan: 'bg-admin-primary-soft text-admin-primary-hover',
    overdue: 'bg-admin-danger-soft text-admin-danger',
    returned: 'bg-admin-success-soft text-admin-success',
    lost: 'bg-admin-neutral-soft text-admin-neutral-text',
};

/** A loan's status, or one of its books', as a coloured pill. */
export function LoanStatusPill({
    status,
}: {
    status: LoanStatus | LoanItemStatus;
}) {
    const { t } = useTranslation();
    const labels: Record<LoanStatus | LoanItemStatus, string> = {
        on_loan: t('Out on loan'),
        overdue: t('Late'),
        returned: t('Returned'),
        lost: t('Lost'),
    };

    return (
        <span className={cn(pillClassName, statusClassNames[status])}>
            {labels[status]}
        </span>
    );
}
