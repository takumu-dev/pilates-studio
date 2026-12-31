import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';
import type { Permission } from '@/modules/people/types';

/** The staff menu has a line between two groups. On a phone, only `work` is in the menu at the bottom. */
export type MenuGroup = 'work' | 'studio' | 'settings';

/** An item of the main menu. A module gives its items in resources/js/modules/<module>/menu.ts. */
export type MenuItem = NavItem & {
    /** The key of a text, for example "schedule.title". */
    title: string;
    icon: LucideIcon;
    /** The items are in the order of these numbers. The coding conventions give each module its numbers. */
    order: number;
    /** Without a group, the item is in `work`. */
    group?: MenuGroup;
    /** Only a user with this permission sees the item. */
    permission?: Permission;
    /** A user with this permission does not see the item. */
    unless?: Permission;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    /** The start of the addresses of all pages of this item, when it is not `href`. */
    areas?: string[];
};
