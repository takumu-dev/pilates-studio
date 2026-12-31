export type Location = {
    id: number;
    name: string;
    timeZone: string;
};

export type TimeZone = 'Asia/Jakarta' | 'Asia/Makassar' | 'Asia/Jayapura';

export type LocationDetails = {
    name: string;
    address: string;
    timeZone: TimeZone;
    taxName: string;
    taxRatePercent: number;
    invoiceCode: string;
};

export type RoomSummary = {
    id: number;
    name: string;
    reformers: number;
    mats: number;
};

/** A location with its rooms. */
export type Place = {
    id: number;
    details: LocationDetails;
    /** The day that it is now at the location, for example "2027-03-01". */
    today: string;
    rooms: RoomSummary[];
};

export type SpotKind = 'reformer' | 'mat';

export type SpotDetails = {
    kind: SpotKind;
    label: string;
    row: number;
    column: number;
};

export type Spot = SpotDetails & { id: number };

export type Room = {
    id: number;
    name: string;
    location: Location;
    rows: number;
    columns: number;
    version: number;
    spots: Spot[];
};
