/** The open-book mark used in the library brand. */
export function BookIcon({
    size = 32,
    colour = '#F2C38B',
}: {
    size?: number;
    colour?: string;
}) {
    return (
        <svg
            width={size}
            height={size}
            viewBox="0 0 24 24"
            fill="none"
            stroke={colour}
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            <path d="M2 5.5c3-1.5 6-1.5 10 1 4-2.5 7-2.5 10-1V19c-3-1.5-6-1.5-10 1-4-2.5-7-2.5-10-1z" />
            <path d="M12 6.5V20" />
        </svg>
    );
}
