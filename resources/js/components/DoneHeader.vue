<script setup lang="ts">
import { Check } from '@lucide/vue';
import PageTitle from '@/components/PageTitle.vue';

defineProps<{ title: string }>();
</script>

<!-- The top of a page that says that a step is done. A keyboard and a screen reader start here. -->
<template>
    <header class="grid justify-items-center gap-2 text-center">
        <span
            class="mb-2 grid size-16 place-items-center rounded-full bg-success-soft text-success"
        >
            <Check class="size-8 stroke-[2.5]" aria-hidden="true" />
        </span>
        <PageTitle v-focus tabindex="-1" class="wrap-anywhere outline-none">{{
            title
        }}</PageTitle>
        <p v-if="$slots.default" class="text-muted-foreground"><slot /></p>
    </header>
</template>
