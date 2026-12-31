<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { localDay, weekday } from '@/lib/localTime';

defineProps<{
    /** For example "2027-01-02". */
    day: string;
    href: NonNullable<InertiaLinkProps['href']>;
    chosen: boolean;
}>();
</script>

<!-- A link to one day. The filters of the page stay. -->
<template>
    <Link
        :href="href"
        preserve-state
        preserve-scroll
        :aria-label="localDay(day, 'UTC')"
        :aria-current="chosen ? 'date' : undefined"
        class="flex h-[68px] flex-col items-center justify-center rounded-lg border bg-card outline-none hover:border-primary focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-[current]:border-primary aria-[current]:bg-primary aria-[current]:text-primary-foreground"
    >
        <span class="text-sm" :class="{ 'text-muted-foreground': !chosen }">{{
            weekday(day, 'short')
        }}</span>
        <span class="text-xl leading-tight font-bold">{{
            Number(day.slice(8))
        }}</span>
    </Link>
</template>
