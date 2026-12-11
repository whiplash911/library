import type { ReactNode } from 'react';
import { SiteFooter } from '@/components/library/site-footer';
import { SiteHeader } from '@/components/library/site-header';

/** The public site's frame: brand header, page content and contact footer. */
export default function LibraryLayout({ children }: { children: ReactNode }) {
    return (
        <div className="flex min-h-screen flex-col bg-cream font-sans text-ink scheme-light">
            <SiteHeader />
            <div className="flex-1">{children}</div>
            <SiteFooter />
        </div>
    );
}
