declare module '@inertiajs/core' {
    export interface InertiaConfig {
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
