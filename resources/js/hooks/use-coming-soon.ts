import { useCallback } from 'react';
import { toast } from 'sonner';
import { useTranslation } from '@/hooks/use-translation';

/** Placeholder handler for controls whose feature isn't built yet. */
export function useComingSoon(): () => void {
    const { t } = useTranslation();

    return useCallback(() => {
        toast.info(t('This part of the administration is coming soon.'));
    }, [t]);
}
