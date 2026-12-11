/** Class names for buttons and button-like links in the administration theme. */

const base =
    'inline-flex h-10 cursor-pointer items-center justify-center gap-2 rounded-lg px-4 text-sm whitespace-nowrap no-underline focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus disabled:cursor-not-allowed disabled:opacity-50';

export const adminButtonClassNames = {
    primary: `${base} border-0 bg-admin-primary font-semibold text-white hover:bg-admin-primary-hover`,
    secondary: `${base} border border-admin-field-border bg-admin-surface font-medium text-admin-text hover:bg-admin-surface-sunken`,
    danger: `${base} border border-admin-danger-border bg-admin-surface font-semibold text-admin-danger hover:bg-admin-danger-soft`,
    dangerSolid: `${base} border-0 bg-admin-danger font-semibold text-white hover:opacity-90`,
    /** A text-only button that looks like a link. */
    link: 'cursor-pointer border-0 bg-transparent p-0 text-sm font-medium whitespace-nowrap text-admin-primary no-underline hover:text-admin-primary-hover hover:underline focus-visible:outline-3 focus-visible:outline-offset-1 focus-visible:outline-admin-focus disabled:cursor-not-allowed disabled:text-admin-text-muted disabled:no-underline',
} as const;

export const adminFieldClassName =
    'h-10 rounded-lg border border-admin-field-border bg-admin-surface px-3 text-[15px] text-admin-text focus:outline-3 focus:outline-offset-1 focus:outline-admin-focus';
