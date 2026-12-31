import type { ComputedRef } from 'vue';
import { computed } from 'vue';
import { t } from '@/lib/texts';
import { useAccess } from '@/modules/people/useAccess';
import type { MenuGroup, MenuItem } from '@/types';

// Each module has its own menu file, so that two modules can change at the same time without a conflict.
const files = import.meta.glob<MenuItem[]>('../modules/*/menu.ts', {
    eager: true,
    import: 'default',
});
const groups: MenuGroup[] = ['work', 'studio', 'settings'];
const items = Object.values(files)
    .flat()
    .sort((a, b) => a.order - b.order);

/** The items that the user can open, in groups. The first group has the pages for the daily work. */
export function useModuleMenu(): ComputedRef<MenuItem[][]> {
    const { can } = useAccess();

    return computed(() =>
        groups.map((group) =>
            items
                .filter(
                    (item) =>
                        (item.group ?? 'work') === group &&
                        (!item.permission || can(item.permission)) &&
                        !(item.unless && can(item.unless)),
                )
                .map((item) => ({ ...item, title: t(item.title) })),
        ),
    );
}
