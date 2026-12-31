<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';

defineProps<{
    icon: LucideIcon;
    title: string;
    text?: string;
}>();
</script>

<!-- A list without rows. The slot is for a button. -->
<template>
    <div
        class="grid justify-items-center gap-2 rounded-xl border bg-card px-6 py-14 text-center"
    >
        <component
            :is="icon"
            class="mb-2 size-10 text-primary"
            aria-hidden="true"
        />
        <p class="text-lg font-bold">{{ title }}</p>
        <p v-if="text" class="max-w-md text-muted-foreground">{{ text }}</p>
        <div v-if="$slots.default" class="mt-3"><slot /></div>
    </div>
</template>
