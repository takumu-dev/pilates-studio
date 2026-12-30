<script setup lang="ts">
defineProps<{
    message?: string;
}>();
</script>

<template>
    <p v-show="message" class="text-sm font-medium text-destructive">
        {{ message }}
    </p>
</template>
