/**
 * Pure helpers for calendar dates expressed as `YYYY-MM-DD` strings.
 * They never apply a timezone, so a date is always the same calendar day.
 */

function toUtcDate(value: string): Date {
    const [year, month, day] = value.split('-').map(Number);

    return new Date(Date.UTC(year, month - 1, day));
}

export function toIsoDate(date: Date): string {
    return date.toISOString().slice(0, 10);
}

export function addDays(value: string, days: number): string {
    const date = toUtcDate(value);
    date.setUTCDate(date.getUTCDate() + days);

    return toIsoDate(date);
}

export function eachDay(start: string, end: string): string[] {
    const days: string[] = [];

    for (let day = start; day <= end; day = addDays(day, 1)) {
        days.push(day);
    }

    return days;
}

export function addMonths(month: string, amount: number): string {
    const [year, monthIndex] = month.split('-').map(Number);
    const date = new Date(Date.UTC(year, monthIndex - 1 + amount, 1));

    return date.toISOString().slice(0, 7);
}

export function dayOfMonth(value: string): number {
    return Number(value.slice(8, 10));
}

/** Short weekday names starting at the user's preferred first day. */
export function weekdayNames(locale: string, weekStartsOn: number): string[] {
    const formatter = new Intl.DateTimeFormat(locale, {
        weekday: 'short',
        timeZone: 'UTC',
    });
    // 2023-01-01 was a Sunday.
    const sunday = Date.UTC(2023, 0, 1);

    return Array.from({ length: 7 }, (_, index) =>
        formatter.format(
            new Date(sunday + ((weekStartsOn + index) % 7) * 86_400_000),
        ),
    );
}

export function monthTitle(month: string, locale: string): string {
    const [year, monthIndex] = month.split('-').map(Number);

    return new Intl.DateTimeFormat(locale, {
        month: 'long',
        year: 'numeric',
        timeZone: 'UTC',
    }).format(new Date(Date.UTC(year, monthIndex - 1, 1)));
}
