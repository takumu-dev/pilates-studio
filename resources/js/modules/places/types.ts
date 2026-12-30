export type Location = {
    id: number;
    name: string;
    timeZone: string;
};

export type Spot = {
    id: number;
    kind: 'reformer' | 'mat';
    label: string;
    row: number;
    column: number;
};

export type Room = {
    id: number;
    name: string;
    location: Location;
    rows: number;
    columns: number;
    spots: Spot[];
};
