import type { BookingSettings } from '@/modules/booking/types';
import type { Location, LocationDetails } from '@/modules/places/types';
import type { SalesChange } from '@/modules/sales/types';
import type { ClassTypeDetails } from '@/modules/schedule/types';

export type TeamRole = 'owner' | 'manager' | 'front_desk' | 'instructor';
export type Role = TeamRole | 'member';

/** What a user can do. The server has the same list, and refuses what a page hides. */
export type Permission =
    | 'manage_team'
    | 'manage_managers'
    | 'manage_members'
    | 'see_history'
    | 'manage_locations'
    | 'manage_rooms'
    | 'manage_sessions'
    | 'manage_settings'
    | 'sell'
    | 'manage_products'
    | 'book_for_self'
    | 'book_for_members'
    | 'record_attendance'
    | 'see_own_sessions'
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

export type Member = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    homeLocationId: number | null;
    isEmailConfirmed: boolean;
};

export type MemberAccount = {
    language: 'id' | 'en';
    /** The member did not set the first password yet. */
    isInvited: boolean;
    consentAt: string | null;
    memberSince: string | null;
};

export type RolesValue = { roles: TeamRole[]; locationIds: number[] };

/** Only the fields that changed. */
export type LocationValue = { locationId: number } & Partial<LocationDetails>;

export type Change = {
    id: number;
    changedAt: string;
    changedBy: string | null;
    person: string | null;
} & (
    | { kind: 'roles'; oldValue: RolesValue; newValue: RolesValue }
    | { kind: 'location'; oldValue: LocationValue; newValue: LocationValue }
    | {
          kind: 'class_type';
          oldValue: Partial<ClassTypeDetails>;
          newValue: ClassTypeDetails;
      }
    | {
          kind: 'booking_settings';
          oldValue: BookingSettings;
          newValue: BookingSettings;
      }
    | SalesChange
);
