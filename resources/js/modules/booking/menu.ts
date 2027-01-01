import { BookmarkCheck, ClipboardCheck, Settings } from '@lucide/vue';
import { edit as settings } from '@/routes/booking-settings';
import { index as bookings } from '@/routes/bookings';
import { index as mySessions } from '@/routes/my-sessions';
import type { MenuItem } from '@/types';

export default [
    {
        title: 'booking.title',
        href: bookings(),
        icon: BookmarkCheck,
        order: 200,
        permission: 'book_for_self',
    },
    {
        title: 'booking.sessions.title',
        href: mySessions(),
        icon: ClipboardCheck,
        order: 205,
        permission: 'see_own_sessions',
    },
    {
        title: 'booking.settings.title',
        href: settings(),
        icon: Settings,
        order: 210,
        group: 'settings',
        permission: 'manage_settings',
    },
] satisfies MenuItem[];
