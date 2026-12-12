import type { ReservationState } from './reservations';
import type { FlashToast } from './ui';

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        /** One-time data the server sends with a redirect (`Inertia::flash`). */
        flashDataType: {
            toast?: FlashToast;
            /** A member was just registered and their invitation emailed. */
            registered?: { id: number; name: string | null; email: string };
            /** The registration email for the user on this page couldn't be sent. */
            invitation_failed?: boolean;
            /** A book was just added to the catalogue. */
            book_added?: { id: number; title: string };
        };
        sharedPageProps: {
            name: string;
            sidebarOpen: boolean;
            auth: {
                user: {
                    id: number;
                    first_name: string | null;
                    last_name: string | null;
                    full_name: string | null;
                } | null;
            };
            /** Null for guests and staff, who can't reserve. */
            reservation: ReservationState | null;
            library: {
                phone: string | null;
                address: string | null;
                openingHours: string | null;
            };
            locale: string;
            supportedLocales: string[];
            translations: Record<string, string>;
            [key: string]: unknown;
        };
    }
}

export {};
