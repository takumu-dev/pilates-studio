import { Ticket } from '@lucide/vue';
import { index as credits } from '@/routes/credits';
import type { MenuItem } from '@/types';

export default [
    {
        title: 'credits.title',
        href: credits(),
        icon: Ticket,
        order: 300,
        // The page of the credits has the link to the own invoices.
        areas: ['/credits', '/invoices'],
        permission: 'see_own_credits',
    },
] satisfies MenuItem[];
