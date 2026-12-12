/** Where a loan stands: books out, books out past the return date, or all back. */
export type LoanStatus = 'on_loan' | 'overdue' | 'returned';

/** Where one book of a loan stands. */
export type LoanItemStatus = 'on_loan' | 'returned' | 'lost';

/** A loan as staff see it (`AdminLoanResource`). */
export type AdminLoan = {
    id: number;
    status: LoanStatus;
    member: {
        id: number;
        full_name: string | null;
        email: string;
        card_number: string | null;
    };
    reservation_id: number | null;
    /** The staff member who lent the books; only on the loan page. */
    lent_by?: string | null;
    loaned_at: string | null;
    /** The return date, `Y-m-d`. */
    due_on: string;
    returned_at: string | null;
    items: {
        id: number;
        copy_id: number;
        status: LoanItemStatus;
        returned_at: string | null;
        book: { id: number; title: string; authors: string[] | null };
    }[];
};

export type AdminLoanFilters = {
    member: string;
    status: LoanStatus | null;
    from: string | null;
    to: string | null;
};

export type LoanStatusOption = { value: LoanStatus; label: string };

/** A member the "New loan" form can lend to. */
export type LoanMemberOption = {
    id: number;
    full_name: string | null;
    email: string;
    card_number: string | null;
};

/** A book with a copy on the shelf, for the "New loan" form. */
export type LendableBook = {
    id: number;
    title: string;
    authors: string[];
    published_year: number | null;
    copies_available: number;
};
