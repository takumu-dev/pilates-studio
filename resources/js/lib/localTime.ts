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

/** The day at the location, for example "Sabtu, 2 Januari 2027". */
export function localDay(time: string, timeZone: string): string {
    return format(time, timeZone, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

/** A day in the next weeks at the location, for example "Sabtu, 2 Januari". */
export function localLongDay(time: string, timeZone: string): string {
    return format(time, timeZone, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    });
}

/** The day at the location, for example "2 Jan 2027". */
export function localDate(time: string, timeZone: string): string {
    return format(time, timeZone, { dateStyle: 'medium' });
}

/** A day that the server already gives for the location, for example "2027-01-02" as "2 Jan 2027". */
export function dayText(day: string): string {
    return format(day, 'UTC', { dateStyle: 'medium' });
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

/** The time at the location for a field of a form, for example "08:00". */
export function localClock(time: string, timeZone: string): string {
    return new Intl.DateTimeFormat('en-GB', {
        timeStyle: 'short',
        timeZone,
    }).format(new Date(time));
}

/** The day at the location for an address or a field of a form, for example "2027-01-02". */
export function dayOf(time: string, timeZone: string): string {
    return new Intl.DateTimeFormat('en-CA', { timeZone }).format(
        new Date(time),
    );
}

/** The name of a day, for example "Sab" or "Sabtu". */
export function weekday(day: string, length: 'short' | 'long'): string {
    return format(day, 'UTC', { weekday: length });
}

/** The short name of the month of a day, for example "Jan". */
export function monthName(day: string): string {
    return format(day, 'UTC', { month: 'short' });
}

/** For example "28 Des 2026 – 3 Jan 2027". */
export function dayRange(firstDay: string, lastDay: string): string {
    return new Intl.DateTimeFormat(usePage().props.locale, {
        dateStyle: 'medium',
        timeZone: 'UTC',
    }).formatRange(new Date(firstDay), new Date(lastDay));
}

const DAY = 24 * 60 * 60 * 1000;

/** For example 7 days after "2026-12-30" is "2027-01-06". */
export function addDays(day: string, days: number): string {
    return new Date(Date.parse(day) + days * DAY).toISOString().slice(0, 10);
}

export function daysBetween(firstDay: string, lastDay: string): number {
    return (Date.parse(lastDay) - Date.parse(firstDay)) / DAY;
}

/** The minutes from one time on the clock to the next one. From "23:30" to "00:20" are 50 minutes. */
export function minutesBetween(start: string, end: string): number {
    return (minuteOfDay(end) - minuteOfDay(start) + 1440) % 1440;
}

/** For example 50 minutes after "23:30" is "00:20". */
export function addMinutes(clock: string, minutes: number): string {
    const minute = (minuteOfDay(clock) + minutes) % 1440;

    return [Math.floor(minute / 60), minute % 60]
        .map((part) => String(part).padStart(2, '0'))
        .join(':');
}

function minuteOfDay(clock: string): number {
    const [hours = 0, minutes = 0] = clock.split(':').map(Number);

    return hours * 60 + minutes;
}
