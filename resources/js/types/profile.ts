import type { CatalogueBook } from './catalogue';
import type { LoanItemStatus, LoanStatus } from './loans';
import type { ReservationStatus } from './reservations';

/** One of the member's own loans. */
export type MemberLoan = {
    id: number;
    status: LoanStatus;
    loaned_at: string | null;
    /** `YYYY-MM-DD`. */
    due_on: string;
    returned_at: string | null;
    reservation_id: number | null;
    items: {
        id: number;
        status: LoanItemStatus;
        returned_at: string | null;
        book: CatalogueBook;
    }[];
};

/** One of the member's own reservations. */
export type MemberReservation = {
    id: number;
    status: ReservationStatus;
    books: CatalogueBook[];
    reserved_at: string | null;
    ready_at: string | null;
    pickup_by: string | null;
    completed_at: string | null;
    cancelled_at: string | null;
};

export type ProfileTab = 'loans' | 'reservations';

export type ProfileMember = {
    full_name: string | null;
    email: string;
    card_number: string | null;
};

export type ProfileSummary = {
    open_loans: number;
    overdue_loans: number;
    active_reservations: number;
};
