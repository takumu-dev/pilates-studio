import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

/** An item of the main menu. A module gives its items in resources/js/modules/<module>/menu.ts. */
export type MenuItem = NavItem & {
    /** The key of a text, for example "schedule.title". */
    title: string;
    icon: LucideIcon;
    /** The items are in the order of these numbers. The coding conventions give each module its numbers. */
    order: number;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
};
