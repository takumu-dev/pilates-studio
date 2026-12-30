import type { MenuItem } from '@/types';

// Each module has its own menu file, so that two modules can change at the same time without a conflict.
const files = import.meta.glob<MenuItem[]>('../modules/*/menu.ts', {
    eager: true,
    import: 'default',
});

export const moduleMenu = Object.values(files)
    .flat()
    .sort((a, b) => a.order - b.order);
