import { CalendarDays, Shapes } from '@lucide/vue';
import { schedule } from '@/routes';
import { index as classTypes } from '@/routes/class-types';
import type { MenuItem } from '@/types';

export default [
    {
        title: 'schedule.title',
        href: schedule(),
        icon: CalendarDays,
        order: 100,
        areas: ['/schedule', '/sessions', '/member-bookings'],
    },
    {
        title: 'schedule.class_types.title',
        href: classTypes(),
        icon: Shapes,
        order: 110,
        group: 'settings',
        permission: 'manage_settings',
    },
] satisfies MenuItem[];
