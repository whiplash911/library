import type { ReactNode } from 'react';
import { AdminSidebar } from '@/components/admin/admin-sidebar';
import { AdminTopbar } from '@/components/admin/admin-topbar';
import { useFlashToast } from '@/hooks/use-flash-toast';

/** The administration frame: navy sidebar, top bar with search and quick actions. */
export default function AdminLayout({ children }: { children: ReactNode }) {
    // Actions such as changing a reservation confirm themselves with a toast.
    useFlashToast();

    return (
        <div className="flex min-h-screen flex-wrap bg-admin-page font-admin text-[15px] text-admin-text scheme-light">
            <AdminSidebar />
            <div className="flex min-w-0 flex-[999_1_560px] flex-col">
                <AdminTopbar />
                {children}
            </div>
        </div>
    );
}
