export type CatalogueBook = {
    id: number;
    title: string;
    author: string;
    /** First genre slug. */
    genre: string | null;
    format: string;
    language: string;
    cover_url: string | null;
    added_at: string | null;
    copies_available: number;
};

export type CatalogueFilters = {
    q: string;
    genre: string | null;
    format: string | null;
    language: string | null;
    added: string | null;
    available: boolean;
    sort: string;
};

export type FilterOption = {
    value: string;
    label: string;
};

export type CatalogueOptions = {
    genres: FilterOption[];
    formats: FilterOption[];
    languages: FilterOption[];
    added: FilterOption[];
    sorts: FilterOption[];
};
