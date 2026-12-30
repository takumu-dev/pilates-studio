import { CalendarDays } from '@lucide/vue';
import { schedule } from '@/routes';
import type { MenuItem } from '@/types';

export default [
    {
        title: 'schedule.title',
        href: schedule(),
        icon: CalendarDays,
        order: 100,
    },
] satisfies MenuItem[];
