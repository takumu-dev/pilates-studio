import { ReceiptText, Tag } from '@lucide/vue';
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
] satisfies MenuItem[];
