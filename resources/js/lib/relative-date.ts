/**
 * "Today", "2 days ago", "Last week"… for a past date, in the given language,
 * capitalised. Counts whole calendar days, so anything since midnight is today.
 */
export function relativeDate(isoDate: string, locale: string): string {
    const startOfToday = new Date();
    startOfToday.setHours(0, 0, 0, 0);
    const startOfDate = new Date(isoDate);
    startOfDate.setHours(0, 0, 0, 0);
    const days = Math.max(
        0,
        Math.round(
            (startOfToday.getTime() - startOfDate.getTime()) / 86_400_000,
        ),
    );

    const relativeTime = new Intl.RelativeTimeFormat(locale, {
        numeric: 'auto',
    });
    const text =
        days < 7
            ? relativeTime.format(-days, 'day')
            : days < 30
              ? relativeTime.format(-Math.floor(days / 7), 'week')
              : relativeTime.format(-Math.floor(days / 30), 'month');

    return text.charAt(0).toLocaleUpperCase(locale) + text.slice(1);
}

/** Whether the date falls on today's calendar day. */
export function isToday(isoDate: string): boolean {
    return new Date(isoDate).toDateString() === new Date().toDateString();
}
