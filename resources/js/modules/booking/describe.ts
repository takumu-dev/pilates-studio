import {
    dayOf,
    localDay,
    localLongDay,
    localShortDay,
    localTime,
    weekday,
} from '@/lib/localTime';
import { t } from '@/lib/texts';
import type { BookingTerms } from '@/modules/booking/types';
import { timeZoneNames } from '@/modules/places/names';
import type { Location, TimeZone } from '@/modules/places/types';
import type { Session } from '@/modules/schedule/types';

/** The time on the clock at the location, for example "08.00 WIB". */
export function clockTime(time: string, { timeZone }: Location): string {
    return `${localTime(time, timeZone)} ${timeZoneNames[timeZone as TimeZone]()}`;
}

/** For example "08.00–08.50 WIB". */
export function sessionTime(session: Session, location: Location): string {
    return `${localTime(session.startsAt, location.timeZone)}–${clockTime(session.endsAt, location)}`;
}

/** For example "Sab, 2 Jan, 08.00 WIB". */
export function startTime({ startsAt }: Session, location: Location): string {
    const { timeZone } = location;
    const day = weekday(dayOf(startsAt, timeZone), 'short');

    return `${day}, ${localShortDay(startsAt, timeZone)}, ${clockTime(startsAt, location)}`;
}

/** The time limit, for example "Jumat, 1 Januari, 20.00 WIB" or "hari ini, 20.00 WIB". */
export function limitTime(time: string, location: Location): string {
    const { timeZone } = location;
    const isToday =
        dayOf(time, timeZone) === dayOf(new Date().toISOString(), timeZone);
    const clock = clockTime(time, location);

    return isToday
        ? t('booking.today', { time: clock })
        : `${localLongDay(time, timeZone)}, ${clock}`;
}

/** Why nobody can book this session now. */
export function closedReason(
    session: Session,
    hasStarted: boolean,
    { opensOn }: BookingTerms,
): string | undefined {
    if (session.isCancelled) {
        return t('booking.refusals.session_cancelled');
    }

    if (hasStarted) {
        return t('booking.refusals.session_started');
    }

    if (session.kind !== 'group') {
        return t('booking.refusals.not_group_class');
    }

    return opensOn === null
        ? undefined
        : t('booking.opens_on', { day: localDay(opensOn, 'UTC') });
}
