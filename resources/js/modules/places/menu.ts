import { MapPin } from '@lucide/vue';
import { index as locations } from '@/routes/locations';
import type { MenuItem } from '@/types';

const item = {
    href: locations(),
    icon: MapPin,
    order: 600,
    group: 'studio',
} as const;

export default [
    {
        ...item,
        title: 'places.title',
        permission: 'manage_locations',
    },
    // The same page. A manager changes only the rooms.
    {
        ...item,
        title: 'places.rooms',
        permission: 'manage_rooms',
        unless: 'manage_locations',
    },
] satisfies MenuItem[];
