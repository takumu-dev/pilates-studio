<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { t } from '@/lib/texts';
import type { NavItem } from '@/types';

defineProps<{
    items: NavItem[];
    /** At the side of a tablet. */
    vertical?: boolean;
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();

function isCurrent(item: NavItem): boolean {
    return (item.areas ?? [item.href]).some((area) =>
        isCurrentOrParentUrl(area),
    );
}
</script>

<!-- The main menu on a phone: always at the bottom of the screen. On a tablet, it is at the side. -->
<template>
    <nav
        :aria-label="t('layout.menu')"
        :class="
            vertical
                ? 'sticky top-0 grid justify-center gap-1 py-4 [&>a]:min-h-[62px] [&>a]:w-[84px]'
                : 'sticky bottom-0 z-10 grid h-16 auto-cols-fr grid-flow-col border-t bg-card'
        "
    >
        <Link
            v-for="item in items"
            :key="item.title"
            :href="item.href"
            :aria-current="isCurrent(item) ? 'page' : undefined"
            class="group flex flex-col items-center justify-center gap-0.5 text-xs font-semibold text-muted-foreground outline-none focus-visible:ring-[3px] focus-visible:ring-ring focus-visible:ring-inset aria-[current]:text-primary"
        >
            <span
                class="rounded-full px-4 py-0.5 group-aria-[current]:bg-accent"
            >
                <component :is="item.icon" class="size-5" aria-hidden="true" />
            </span>
            {{ item.title }}
        </Link>
    </nav>
</template>
