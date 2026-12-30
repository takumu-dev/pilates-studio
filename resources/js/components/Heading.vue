<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
}>();
</script>

<!-- The title of a section. -->
<template>
    <header>
        <h2 class="text-lg font-bold">{{ title }}</h2>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>
