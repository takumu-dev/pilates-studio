import { usePage } from '@inertiajs/vue3';

function format(
    time: string,
    timeZone: string,
    options: Intl.DateTimeFormatOptions,
): string {
    return new Intl.DateTimeFormat(usePage().props.locale, {
        ...options,
        timeZone,
    }).format(new Date(time));
}

/** The day at the location, for example "Sabtu, 02 Januari 2027". */
export function localDay(time: string, timeZone: string): string {
    return format(time, timeZone, { dateStyle: 'full' });
}

/** The day at the location, for example "2 Jan 2027". */
export function localDate(time: string, timeZone: string): string {
    return format(time, timeZone, { dateStyle: 'medium' });
}

/** A day that the server already gives for the location, for example "2027-01-02" as "2 Jan 2027". */
export function dayText(day: string): string {
    return format(day, 'UTC', { dateStyle: 'medium' });
}

/** For example "30 Des 2026 – 27 Feb 2027". */
export function dayRange(firstDay: string, lastDay: string): string {
    return new Intl.DateTimeFormat(usePage().props.locale, {
        dateStyle: 'medium',
        timeZone: 'UTC',
    }).formatRange(new Date(firstDay), new Date(lastDay));
}

/** A day in the last weeks at the location, for example "2 Jan". */
export function localShortDay(time: string, timeZone: string): string {
    return format(time, timeZone, { day: 'numeric', month: 'short' });
}

/** The time at the location, for example "08.00". */
export function localTime(time: string, timeZone: string): string {
    return format(time, timeZone, {
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });
}
