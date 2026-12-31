import { ReceiptText, Tag } from '@lucide/vue';
import { index as invoices } from '@/routes/invoices';
import { index as products } from '@/routes/products';
import { index as sales } from '@/routes/sales';
import type { MenuItem } from '@/types';

export default [
    {
        title: 'sales.title',
        href: sales(),
        icon: ReceiptText,
        order: 400,
        permission: 'sell',
    },
    {
        title: 'sales.products.title',
        href: products(),
        icon: Tag,
        order: 410,
        group: 'settings',
        permission: 'manage_products',
    },
    {
        title: 'sales.invoice.mine',
        href: invoices(),
        icon: ReceiptText,
        order: 420,
        group: 'settings',
        permission: 'see_own_invoices',
    },
] satisfies MenuItem[];
