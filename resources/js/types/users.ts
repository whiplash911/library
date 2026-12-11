export type UserStatus = 'active' | 'pending' | 'suspended';

export type UserRoleName = 'admin' | 'member';

/** A library account as staff see it. */
export type AdminUser = {
    id: number;
    full_name: string | null;
    email: string;
    phone: string | null;
    card_number: string | null;
    role: UserRoleName;
    status: UserStatus;
    /** When the account was created, i.e. when the member was invited. */
    invited_at: string | null;
    registered_at: string | null;
    revoked_at: string | null;
};

export type AdminUserFilters = {
    search: string;
    status: UserStatus | null;
};

export type AdminUserCounts = Record<UserStatus | 'all', number>;

/** A Laravel paginator as an API resource collection serialises it. */
export type Paginated<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
};

/** The pending user's current registration invitation. */
export type UserInvitation = {
    sent_at: string | null;
    expired: boolean;
};
