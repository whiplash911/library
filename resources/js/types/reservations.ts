import type { CatalogueBook, FilterOption } from './catalogue';

export type ReservationStatus = 'pending' | 'ready' | 'completed' | 'cancelled';

/** A reservation as the admin list shows it. */
export type AdminReservation = {
    id: number;
    status: ReservationStatus;
    member: {
        id: number;
        full_name: string | null;
        email: string;
        card_number: string | null;
    };
    books_count: number;
    first_book_title: string | null;
    reserved_at: string | null;
    ready_at: string | null;
    pickup_by: string | null;
    completed_at: string | null;
    cancelled_at: string | null;
};

export type AdminReservationFilters = {
    member: string;
    status: ReservationStatus | null;
    /** `YYYY-MM-DD`, inclusive. */
    from: string | null;
    to: string | null;
};

/** One reservation with its member and books, for the admin detail page. */
export type AdminReservationDetail = {
    id: number;
    status: ReservationStatus;
    reserved_at: string | null;
    ready_at: string | null;
    pickup_by: string | null;
    completed_at: string | null;
    cancelled_at: string | null;
    /** Books can be added or removed while the reservation is pending or ready. */
    can_change_books: boolean;
    /** The loan made when the reservation was completed. */
    loan_id: number | null;
    member: {
        id: number;
        full_name: string | null;
        email: string;
        phone: string | null;
        card_number: string | null;
    };
    books: CatalogueBook[];
};

export type ReservationStatusOption = FilterOption & {
    value: ReservationStatus;
};

/** The signed-in member's reservation cart and limits, shared with every page. */
export type ReservationState = {
    /** The books in the cart, in the order they were added. */
    books: CatalogueBook[];
    /** When the cart is dropped unless it changes. Null when it's empty. */
    expires_at: string | null;
    /** Books in the member's pending and ready reservations. */
    reserved_book_ids: number[];
    open_reservations: number;
    max_open_reservations: number;
    /** The most books one reservation holds. */
    max_books: number;
};
