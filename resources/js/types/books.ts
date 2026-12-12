export type AdminAuthor = {
    id: number;
    name: string;
};

export type AdminGenre = {
    id: number;
    slug: string;
    /** The English name; translate it for display. */
    name: string;
};

/** A catalogue record as staff see it (`AdminBookResource`). */
export type AdminBook = {
    id: number;
    title: string;
    /** In credit order. */
    authors: AdminAuthor[];
    genres: AdminGenre[];
    isbn: string | null;
    publisher: string | null;
    published_year: number | null;
    pages: number | null;
    language: string;
    description: string | null;
    cover_url: string | null;
    /** Free and on-loan copies; lost copies aren't counted. */
    copies_total: number;
    /** Free copies, on the shelf. */
    copies_available: number;
    added_at: string | null;
};

export type AdminBookFilters = {
    search: string;
};

/** An author or genre picked in the book form: an existing one, or a new name. */
export type BookCredit =
    | { id: number; name: string }
    | { id: null; name: string };

/** Where a copy is: on the shelf, on loan, or lost. */
export type CopyStatus = 'free' | 'circulating' | 'lost';

/** A copy of a book, as staff see it (`BookCopyResource`). */
export type AdminBookCopy = {
    id: number;
    status: CopyStatus;
    added_at: string | null;
    /** The member who has the copy, while it is on loan. */
    borrower: { id: number; full_name: string | null } | null;
    /** The loan the copy is out on, while it is on loan. */
    loan: { id: number; due_on: string } | null;
};
