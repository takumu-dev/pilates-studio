import type { Location, RoomSummary, TimeZone } from '@/modules/places/types';

/** A time is in UTC, for example "2027-01-02T01:00:00.000000Z". */
export type Session = {
    id: number;
    kind: 'group' | 'private';
    roomId: number;
    classType: string;
    classTypeId: number;
    instructor: string;
    instructorId: number;
    startsAt: string;
    endsAt: string;
    isCancelled: boolean;
    version: number;
};

/** A session on the schedule. */
export type ScheduledSession = {
    session: Session;
    spots: number;
    taken: number;
    hasStarted: boolean;
    hasEnded: boolean;
};

/** A session in the list of its instructor. */
export type OwnSession = {
    session: Session;
    location: Location;
    roomName: string;
    spots: number;
    taken: number;
};

export type ClassTypeDetails = {
    name: string;
    /** The usual length. */
    minutes: number;
};

export type ClassType = ClassTypeDetails & { id: number };

export type Instructor = { id: number; name: string };

export type ScheduleLocation = { id: number; name: string; timeZone: TimeZone };

/** A location, with all that a new class needs. */
export type ClassLocation = ScheduleLocation & {
    /** The day that it is now at the location, for example "2027-03-01". */
    today: string;
    rooms: RoomSummary[];
    instructors: Instructor[];
};

/** A session cannot have this time, because the instructor or the room has a different session. */
export type Overlap = {
    time: { startsAt: string; endsAt: string };
    kind: 'instructor' | 'room';
    other: Session;
    otherRoom: string;
    otherLocation: string;
};
