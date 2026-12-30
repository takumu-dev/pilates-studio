/** A time is in UTC, for example "2027-01-02T01:00:00.000000Z". */
export type Session = {
    id: number;
    classType: string;
    instructor: string;
    startsAt: string;
    endsAt: string;
};
