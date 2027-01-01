import type { MemberCredits } from '@/modules/credits/types';
import type { Location, Spot } from '@/modules/places/types';
import type { CreditKind } from '@/modules/sales/types';
import type { Session } from '@/modules/schedule/types';

export type BookingState =
    | 'booked'
    | 'cancelled_in_time'
    | 'cancelled_late'
    | 'cancelled_by_studio'
    | 'attended'
    | 'no_show';

/** A time is in UTC, for example "2027-01-02T01:00:00.000000Z". */
export type Booking = {
    id: number;
    memberId: number;
    session: Session;
    roomName: string;
    location: Location;
    /** A manager can remove it later, but the booking keeps it. */
    spot: Spot;
    state: BookingState;
    /** The credit that paid. `left` counts the credits of the same purchase. */
    credit: { kind: CreditKind; lastValidOn: string; left: number };
    /** The last moment for a cancel that returns the credit. */
    cancelUntil: string;
    /** A cancel at this moment returns the credit. */
    isInTime: boolean;
    /** The session did not end, and the booking is not cancelled. */
    isNext: boolean;
    canCancel: boolean;
};

/** One line of the attendance list. With the state "booked", nobody recorded yet who came. */
export type Attendance = {
    id: number;
    memberName: string;
    spot: Spot;
    state: BookingState;
};

/** What a booking at this moment costs, and what its cancel would do. */
export type BookingTerms = {
    /** The credits that pay. Null when the member has none for this session. */
    credits: MemberCredits | null;
    cancelHours: number;
    cancelUntil: string;
    isInTime: boolean;
    /** The first day for a booking. Null when it is possible now. */
    opensOn: string | null;
};

export type BookingSettings = {
    cancelHours: number;
    daysAhead: number;
    version: number;
};
