import type { Location } from '@/modules/places/types';
import type { SalesChange } from '@/modules/sales/types';

export type TeamRole = 'owner' | 'manager' | 'front_desk' | 'instructor';
export type Role = TeamRole | 'member';

/** What a user can do. The server has the same list, and refuses what a page hides. */
export type Permission =
    | 'manage_team'
    | 'manage_managers'
    | 'see_history'
    | 'sell'
    | 'manage_products'
    | 'book_for_self'
    | 'see_own_invoices';

export type Access = {
    roles: Role[];
    permissions: Permission[];
    /** The own locations. It is empty for an owner, who has all locations. */
    locations: Location[];
};

export type TeamPerson = {
    id: number;
    name: string;
    email: string;
    roles: TeamRole[];
    locationIds: number[];
    hasTwoFactor: boolean;
    needsTwoFactor: boolean;
    invitedAt: string | null;
    canChange: boolean;
    canChangeRoles: boolean;
};

export type RolesValue = { roles: TeamRole[]; locationIds: number[] };

export type Change = {
    id: number;
    changedAt: string;
    changedBy: string | null;
    person: string | null;
} & (
    { kind: 'roles'; oldValue: RolesValue; newValue: RolesValue } | SalesChange
);

export type Member = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    isEmailConfirmed: boolean;
};
