import { History, IdCard, Users } from '@lucide/vue';
import { history } from '@/routes';
import { index as members } from '@/routes/members';
import { index as team } from '@/routes/team';
import type { MenuItem } from '@/types';

export default [
    {
        title: 'people.members.title',
        href: members(),
        icon: Users,
        order: 705,
        group: 'work',
        permission: 'manage_members',
    },
    {
        title: 'people.team.title',
        href: team(),
        icon: IdCard,
        order: 700,
        group: 'studio',
        permission: 'manage_team',
    },
    {
        title: 'people.history.menu',
        href: history(),
        icon: History,
        order: 710,
        group: 'settings',
        permission: 'see_history',
    },
] satisfies MenuItem[];
