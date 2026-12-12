import { useTranslation } from '@/hooks/use-translation';
import { cn } from '@/lib/utils';
import type { LoanItemStatus, LoanStatus, ReservationStatus } from '@/types';

type Status = LoanStatus | LoanItemStatus | ReservationStatus;

type Tone = 'active' | 'ready' | 'danger' | 'done' | 'muted';

const tones: Record<Tone, string> = {
    active: 'border-apricot bg-sand text-rust',
    ready: 'border-honey bg-honey/25 text-rust',
    danger: 'border-error-border bg-error-bg text-error-text',
    done: 'border-sage bg-sage/20 text-moss',
    muted: 'border-line bg-paper text-ink-muted',
};

const looks: Record<Status, { tone: Tone; label: string }> = {
    pending: { tone: 'active', label: 'Pending' },
    ready: { tone: 'ready', label: 'Ready for pick-up' },
    completed: { tone: 'done', label: 'Picked up' },
    cancelled: { tone: 'muted', label: 'Cancelled' },
    on_loan: { tone: 'active', label: 'With you' },
    overdue: { tone: 'danger', label: 'Late' },
    returned: { tone: 'done', label: 'Returned' },
    lost: { tone: 'muted', label: 'Lost' },
};

/** The status of a member's reservation, loan or borrowed book, in the warm theme. */
export function StatusPill({
    status,
    className,
}: {
    status: Status;
    className?: string;
}) {
    const { t } = useTranslation();
    const look = looks[status];

    return (
        <span
            className={cn(
                'inline-flex min-h-7 items-center rounded-full border px-3 text-sm font-semibold whitespace-nowrap',
                tones[look.tone],
                className,
            )}
        >
            {t(look.label)}
        </span>
    );
}
