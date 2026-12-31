<script setup lang="ts">
defineProps<{
    rows: { name: string; value: string }[];
}>();
</script>

<!-- Names at the left and values at the right, with a line between two rows. -->
<template>
    <dl class="divide-y">
        <div
            v-for="{ name, value } in rows"
            :key="name"
            class="flex items-baseline justify-between gap-4 py-3"
        >
            <dt class="text-md text-muted-foreground">{{ name }}</dt>
            <dd class="min-w-0 text-right wrap-anywhere">{{ value }}</dd>
        </div>
    </dl>
</template>
