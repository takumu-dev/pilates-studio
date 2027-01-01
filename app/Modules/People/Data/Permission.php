<?php

declare(strict_types=1);

namespace App\Modules\People\Data;

/**
 * What a user can do. To manage the managers is also to manage the owners and all locations of a
 * person. Each new page or action adds its case here, and a row in PermissionsTest.
 *
 * A route asks with ->can(Permission::SeeHistory). An action that belongs to one location asks
 * FindAccess with this location.
 */
enum Permission: string
{
    case ManageTeam = 'manage_team';
    case ManageManagers = 'manage_managers';
    case ManageMembers = 'manage_members';
    case SeeHistory = 'see_history';
    case ManageLocations = 'manage_locations';
    case ManageRooms = 'manage_rooms';
    case ManageSessions = 'manage_sessions';
    case ManageSettings = 'manage_settings';
    /** To sell a product and to record a payment. */
    case Sell = 'sell';
    case ManageProducts = 'manage_products';
    case BookForSelf = 'book_for_self';
    /** To book and to cancel for a member. */
    case BookForMembers = 'book_for_members';
    /** RecordAttendance permits the own sessions of an instructor, and the own locations of the staff. */
    case RecordAttendance = 'record_attendance';
    /** The sessions that the user gives as an instructor. */
    case SeeOwnSessions = 'see_own_sessions';
    case SeeOwnInvoices = 'see_own_invoices';

    /**
     * @return list<Role>
     */
    public function roles(): array
    {
        return match ($this) {
            self::ManageTeam => [Role::Owner, Role::Manager],
            self::ManageManagers => [Role::Owner],
            self::ManageMembers => [Role::Owner, Role::Manager, Role::FrontDesk],
            self::SeeHistory => [Role::Owner],
            self::ManageLocations => [Role::Owner],
            self::ManageRooms => [Role::Owner, Role::Manager],
            self::ManageSessions => [Role::Owner, Role::Manager, Role::FrontDesk],
            self::ManageSettings => [Role::Owner],
            self::Sell => [Role::Owner, Role::Manager, Role::FrontDesk],
            self::ManageProducts => [Role::Owner],
            self::BookForSelf => [Role::Member],
            self::BookForMembers => [Role::Owner, Role::Manager, Role::FrontDesk],
            self::RecordAttendance => [Role::Owner, Role::Manager, Role::FrontDesk, Role::Instructor],
            self::SeeOwnSessions => [Role::Instructor],
            self::SeeOwnInvoices => [Role::Member],
        };
    }
}
