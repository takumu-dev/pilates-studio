<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { t } from '@/lib/texts';
import type { NavItem } from '@/types';

defineProps<{
    items: NavItem[];
}>();

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<!-- The main menu on a phone: always at the bottom of the screen. -->
<template>
    <nav
        :aria-label="t('layout.menu')"
        class="sticky bottom-0 z-10 grid h-16 auto-cols-fr grid-flow-col border-t bg-card"
    >
        <Link
            v-for="item in items"
            :key="item.title"
            :href="item.href"
            :aria-current="
                isCurrentOrParentUrl(item.area ?? item.href)
                    ? 'page'
                    : undefined
            "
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
