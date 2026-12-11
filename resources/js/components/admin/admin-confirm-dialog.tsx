import type { ReactNode } from 'react';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

/**
 * A confirmation step before an action staff can't undo. The dialog renders
 * outside the admin layout, so it carries the admin theme itself. `children`
 * is the footer: the confirm form or button, and a way to go back.
 */
export function AdminConfirmDialog({
    open,
    onOpenChange,
    title,
    description,
    children,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    description: ReactNode;
    children: ReactNode;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="border-admin-border bg-admin-surface font-admin text-admin-text">
                <DialogHeader>
                    <DialogTitle className="text-lg font-semibold">
                        {title}
                    </DialogTitle>
                    <DialogDescription className="text-[15px] text-admin-text-muted">
                        {description}
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter className="gap-2">{children}</DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
